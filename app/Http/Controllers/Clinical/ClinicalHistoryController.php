<?php

namespace App\Http\Controllers\Clinical;

use App\Http\Controllers\Controller;
use App\Http\Presenters\ClinicalPresenter;
use App\Http\Presenters\PatientPresenter;
use App\Models\Assessment;
use App\Models\ClinicalRecord;
use App\Models\ClinicalRevision;
use App\Models\Patient;
use App\Models\PatientBackground;
use App\Models\ProgressNote;
use App\Support\Audit;
use App\Support\ClinicalCatalog;
use App\Support\ClinicSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Pestaña Historia clínica: antecedentes, lista de episodios, impresión e historial de cambios. */
class ClinicalHistoryController extends Controller
{
    public function index(Request $request, Patient $patient): Response
    {
        Gate::authorize('viewAny', ClinicalRecord::class);

        $patient->load(['latestConsent', 'background.editor:id,name']);
        $records = $patient->clinicalRecords()
            ->with('physiotherapist:id,name')
            ->withCount('assessments')
            ->orderByRaw("case when status = 'abierta' then 0 else 1 end")
            ->orderByDesc('opened_on')
            ->orderByDesc('id')
            ->get();

        Audit::record('viewed', $patient, meta: ['section' => 'historia_clinica']);

        return Inertia::render('patients/history/index', [
            'patient' => PatientPresenter::header($patient),
            'background' => ClinicalPresenter::background($patient->background, $request->user()),
            'backgroundFields' => PatientBackground::FIELDS,
            'records' => $records->map(fn (ClinicalRecord $r) => ClinicalPresenter::recordRow($r)),
            'can' => [
                'createRecord' => $request->user()->can('create', [ClinicalRecord::class, $patient]),
                'updateBackground' => $request->user()->can('view-clinical') && ! $patient->trashed(),
            ],
        ]);
    }

    public function updateBackground(Request $request, Patient $patient): RedirectResponse
    {
        abort_if($patient->trashed(), 403);

        $background = $patient->background ?? $patient->background()->make();
        Gate::authorize('update', $background);

        $validated = $request->validate(
            array_fill_keys(array_keys(PatientBackground::FIELDS), ['nullable', 'string', 'max:5000']),
            attributes: array_map('mb_strtolower', PatientBackground::FIELDS),
        );

        $background->fill($validated)->save();

        return back()->with('success', 'Antecedentes guardados.');
    }

    /** Vista imprimible de toda la historia clínica (para entregar al paciente si la solicita). */
    public function print(Request $request, Patient $patient): Response
    {
        Gate::authorize('viewAny', ClinicalRecord::class);

        $patient->load('background');
        $records = $patient->clinicalRecords()
            ->with(['physiotherapist:id,name', 'assessments' => fn ($q) => $q->orderBy('assessed_on')->orderBy('id'),
                'assessments.assessor:id,name', 'assessments.romMeasurements', 'assessments.strengthMeasurements',
                'assessments.clinicalRecord'])
            ->orderBy('opened_on')
            ->orderBy('id')
            ->get();

        Audit::record('printed', $patient, meta: ['section' => 'historia_clinica']);

        $background = $patient->background;

        return Inertia::render('patients/history/print', [
            'patient' => PatientPresenter::detail($patient),
            'background' => collect(PatientBackground::FIELDS)
                ->map(fn ($label, $field) => ['label' => $label, 'value' => $background?->{$field}])
                ->values(),
            'records' => $records->map(fn (ClinicalRecord $r) => [
                ...ClinicalPresenter::recordRow($r),
                ...collect(ClinicalRecord::TEXT_FIELDS)->map(fn ($label, $field) => $r->{$field})->all(),
                'assessments' => $r->assessments->map(fn (Assessment $a) => ClinicalPresenter::assessmentDetail($a)),
            ]),
            'textLabels' => ClinicalRecord::TEXT_FIELDS,
            'clinic' => [
                'name' => ClinicSettings::get('clinic_name'),
                'address' => ClinicSettings::get('address'),
                'phone' => ClinicSettings::get('phone'),
            ],
            'printedBy' => $request->user()->name,
        ]);
    }

    /** Historial de cambios (valores anteriores) de antecedentes, episodios o evaluaciones. */
    public function revisions(Patient $patient, string $type, int $id): JsonResponse
    {
        $model = $this->revisable($patient, $type, $id);
        Gate::authorize('viewRevisions', $model);

        $labels = match (true) {
            $model instanceof PatientBackground => PatientBackground::FIELDS,
            $model instanceof ClinicalRecord => ClinicalRecord::TEXT_FIELDS,
            $model instanceof ProgressNote => [...ProgressNote::TEXT_FIELDS, 'pain_score' => 'Dolor (EVA)'],
            default => [...Assessment::TEXT_FIELDS, ...Assessment::MEASUREMENT_FIELDS],
        };

        $revisions = $model->revisions()->with('changer:id,name')->limit(200)->get()
            ->map(fn (ClinicalRevision $r) => [
                'id' => $r->id,
                'field' => $labels[$r->field] ?? $r->field,
                'old_value' => $this->display($r->field, $r->old_value),
                'changed_by' => $r->changer?->name,
                'changed_at' => $r->created_at?->toIso8601String(),
            ]);

        return response()->json(['revisions' => $revisions])->header('Cache-Control', 'private, no-store');
    }

    private function revisable(Patient $patient, string $type, int $id): Model
    {
        $model = match ($type) {
            'antecedentes' => PatientBackground::where('patient_id', $patient->id)->find($id),
            'episodio' => ClinicalRecord::where('patient_id', $patient->id)->find($id),
            'evaluacion' => Assessment::whereHas('clinicalRecord', fn ($q) => $q->where('patient_id', $patient->id))->find($id),
            'nota' => ProgressNote::where('patient_id', $patient->id)->find($id),
            default => null,
        };

        abort_unless($model, 404);

        return $model;
    }

    /** Las copias de mediciones se muestran como texto legible. */
    private function display(string $field, ?string $value): ?string
    {
        if ($value === null || ! in_array($field, ['rom_measurements', 'strength_measurements'], true)) {
            return $value;
        }

        $rows = json_decode($value, true) ?: [];
        if ($rows === []) {
            return '(sin mediciones)';
        }

        return collect($rows)->map(function (array $r) use ($field) {
            $side = $r['side'] === 'no_aplica' ? '' : ' '.($r['side'] === 'izquierdo' ? 'izq.' : 'der.');

            return $field === 'rom_measurements'
                ? ClinicalCatalog::jointLabel($r['joint']).' · '.ClinicalCatalog::movementLabel($r['joint'], $r['movement'])."{$side} ({$r['mode']}): {$r['degrees']}°"
                : ClinicalCatalog::muscleLabel($r['muscle_group'])."{$side}: {$r['grade']}/5";
        })->implode("\n");
    }
}
