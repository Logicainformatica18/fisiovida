<?php

namespace App\Http\Controllers;

use App\Enums\ConsentSigner;
use App\Http\Presenters\PatientPresenter;
use App\Models\ConsentTemplate;
use App\Models\Patient;
use App\Models\PatientConsent;
use App\Support\Audit;
use App\Support\ClinicSettings;
use App\Support\PrivateFiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Pestaña Consentimiento de la ficha del paciente. */
class PatientConsentController extends Controller
{
    public function index(Request $request, Patient $patient): Response
    {
        Gate::authorize('view', $patient);

        $patient->load(['latestConsent']);
        $consents = $patient->consents()->with(['template:id,version', 'creator:id,name', 'revoker:id,name'])->get();
        $template = ConsentTemplate::current();

        return Inertia::render('patients/consent', [
            'patient' => PatientPresenter::header($patient),
            'consents' => $consents->map(fn (PatientConsent $c) => PatientPresenter::consent($patient, $c)),
            'currentTemplate' => $template ? ['id' => $template->id, 'version' => $template->version] : null,
            'signerDefaults' => [
                'patient' => [
                    'name' => $patient->full_name,
                    'document' => $patient->document_type->shortLabel().' '.$patient->document_number,
                ],
                'guardian' => $patient->hasGuardian() ? [
                    'name' => $patient->guardian_name,
                    'document' => $patient->guardian_document_type?->shortLabel().' '.$patient->guardian_document_number,
                    'relationship' => $patient->guardian_relationship?->label(),
                ] : null,
            ],
            'maxDocumentMb' => (int) config('fisiovida.consent_document_max_mb'),
            'can' => ['manage' => $request->user()->can('manageConsents', $patient)],
        ]);
    }

    /** Formato imprimible para firmar en papel. */
    public function print(Patient $patient): Response
    {
        Gate::authorize('view', $patient);

        $template = ConsentTemplate::current();
        abort_if(! $template, 404);

        return Inertia::render('patients/consent-print', [
            'template' => ['version' => $template->version, 'title' => $template->title, 'body' => $template->renderBody()],
            'patient' => [
                'full_name' => $patient->full_name,
                'code' => $patient->code,
                'document' => $patient->document_type->shortLabel().' '.$patient->document_number,
                'is_minor' => $patient->isMinor(),
            ],
            'guardian' => $patient->hasGuardian() ? [
                'name' => $patient->guardian_name,
                'document' => $patient->guardian_document_type?->shortLabel().' '.$patient->guardian_document_number,
                'relationship' => $patient->guardian_relationship?->label(),
            ] : null,
            'clinicName' => ClinicSettings::get('clinic_name'),
        ]);
    }

    public function store(Request $request, Patient $patient): RedirectResponse
    {
        Gate::authorize('manageConsents', $patient);

        $template = ConsentTemplate::current();
        if (! $template) {
            return back()->with('error', 'No hay una plantilla de consentimiento vigente. Pide al administrador que la publique.');
        }

        $validated = $request->validate([
            'signed_by' => ['required', Rule::enum(ConsentSigner::class)],
            'accepted_at' => ['required', 'date', 'before_or_equal:now', 'after:'.now()->subYear()->toDateString()],
            'accepts_data_processing' => ['accepted'],
            'accepts_media' => ['boolean'],
            'accepts_reminders' => ['boolean'],
            'document' => ['nullable', ...$this->documentRules()],
        ], [
            'accepts_data_processing.accepted' => 'Sin la aceptación del tratamiento de datos no se puede registrar el consentimiento.',
            'accepted_at.before_or_equal' => 'La fecha de firma no puede ser futura.',
            'accepted_at.after' => 'La fecha de firma no puede tener más de un año de antigüedad.',
        ], [
            'signed_by' => 'quién firma',
            'accepted_at' => 'la fecha de firma',
            'document' => 'el documento firmado',
        ]);

        $signer = ConsentSigner::from($validated['signed_by']);

        if ($patient->isMinor() && $signer === ConsentSigner::Paciente) {
            throw ValidationException::withMessages(['signed_by' => 'El paciente es menor de edad: firma su apoderado.']);
        }

        if ($signer === ConsentSigner::Apoderado && ! $patient->hasGuardian()) {
            throw ValidationException::withMessages(['signed_by' => 'El paciente no tiene un apoderado registrado. Agrégalo en sus datos.']);
        }

        DB::transaction(function () use ($patient, $template, $validated, $signer, $request) {
            $consent = new PatientConsent([
                'consent_template_id' => $template->id,
                'accepted_at' => $validated['accepted_at'],
                'signed_by' => $signer,
                ...$this->signerSnapshot($patient, $signer),
                'accepts_data_processing' => true,
                'accepts_media' => (bool) ($validated['accepts_media'] ?? false),
                'accepts_reminders' => (bool) ($validated['accepts_reminders'] ?? false),
            ]);
            $consent->patient()->associate($patient);

            if ($request->hasFile('document')) {
                $this->attachFile($consent, $patient, $request->file('document'));
            }

            $consent->save();
        });

        return redirect()->route('patients.consents.index', $patient)->with('success', 'Consentimiento registrado.');
    }

    /** Adjuntar (o reemplazar) el documento firmado de un consentimiento existente. */
    public function attachDocument(Request $request, Patient $patient, PatientConsent $consent): RedirectResponse
    {
        Gate::authorize('manageConsents', $patient);
        abort_unless($consent->patient_id === $patient->id, 404);

        $request->validate(['document' => ['required', ...$this->documentRules()]], attributes: ['document' => 'el documento firmado']);

        $previous = $consent->document_path;
        $this->attachFile($consent, $patient, $request->file('document'));
        $consent->save();

        PrivateFiles::delete($previous);

        return back()->with('success', 'Documento firmado adjuntado.');
    }

    public function revoke(Request $request, Patient $patient, PatientConsent $consent): RedirectResponse
    {
        Gate::authorize('manageConsents', $patient);
        abort_unless($consent->patient_id === $patient->id, 404);

        if ($consent->isRevoked()) {
            return back()->with('error', 'Ese consentimiento ya estaba revocado.');
        }

        $validated = $request->validate(
            ['reason' => ['required', 'string', 'max:500']],
            attributes: ['reason' => 'el motivo'],
        );

        $consent->revoked_at = now();
        $consent->revoked_by = $request->user()->id;
        $consent->revoked_reason = $validated['reason'];
        $consent->save();

        return back()->with('success', 'Consentimiento revocado.');
    }

    /** Ver o descargar el documento firmado (URL firmada + sesión + Policy). */
    public function document(Patient $patient, PatientConsent $consent): BinaryFileResponse
    {
        Gate::authorize('view', $patient);
        abort_unless($consent->patient_id === $patient->id && $consent->hasDocument(), 404);

        Audit::record('downloaded', $consent);

        $extension = pathinfo($consent->document_path, PATHINFO_EXTENSION);

        return PrivateFiles::response(
            $consent->document_path,
            "consentimiento-{$patient->code}-{$consent->id}.{$extension}",
            $consent->document_mime,
        );
    }

    /** @return list<string> */
    private function documentRules(): array
    {
        $maxKb = (int) config('fisiovida.consent_document_max_mb') * 1024;

        // mimetypes valida el contenido real del archivo (fileinfo), no solo la extensión.
        return ['file', 'mimetypes:application/pdf,image/jpeg,image/png', 'extensions:pdf,jpg,jpeg,png', "max:{$maxKb}"];
    }

    private function attachFile(PatientConsent $consent, Patient $patient, UploadedFile $file): void
    {
        $consent->document_path = PrivateFiles::store($file, "patients/{$patient->id}/consents");
        $consent->document_mime = $file->getMimeType();
        $consent->document_size = $file->getSize();
        $consent->document_original_name = mb_substr($file->getClientOriginalName(), 0, 200);
    }

    /** Copia de los datos de quien firma en ese momento. */
    private function signerSnapshot(Patient $patient, ConsentSigner $signer): array
    {
        if ($signer === ConsentSigner::Apoderado) {
            return [
                'signer_name' => $patient->guardian_name,
                'signer_document_type' => $patient->guardian_document_type,
                'signer_document_number' => $patient->guardian_document_number,
                'signer_relationship' => $patient->guardian_relationship,
            ];
        }

        return [
            'signer_name' => $patient->full_name,
            'signer_document_type' => $patient->document_type,
            'signer_document_number' => $patient->document_number,
            'signer_relationship' => null,
        ];
    }
}
