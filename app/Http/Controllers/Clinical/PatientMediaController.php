<?php

namespace App\Http\Controllers\Clinical;

use App\Enums\MediaKind;
use App\Http\Controllers\Controller;
use App\Http\Presenters\PatientPresenter;
use App\Jobs\GenerateMediaThumbnail;
use App\Models\ClinicalRecord;
use App\Models\Patient;
use App\Models\PatientMedia;
use App\Support\Audit;
use App\Support\PrivateFiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Pestaña Fotos y videos. */
class PatientMediaController extends Controller
{
    public function index(Request $request, Patient $patient): Response
    {
        Gate::authorize('viewAny', PatientMedia::class);

        $filters = $request->validate([
            'episodio' => ['nullable', 'integer'],
            'tipo' => ['nullable', Rule::enum(MediaKind::class)],
        ]);

        $patient->load('latestConsent');
        $records = $patient->clinicalRecords()->orderByDesc('opened_on')->get();

        $media = $patient->media()
            ->with(['creator:id,name', 'clinicalRecord'])
            ->when($filters['episodio'] ?? null, fn ($q, $id) => $q->where('clinical_record_id', $id))
            ->when($filters['tipo'] ?? null, fn ($q, $kind) => $q->where('kind', $kind))
            ->orderByDesc('taken_on')
            ->orderByDesc('id')
            ->paginate(48)
            ->withQueryString()
            ->through(fn (PatientMedia $m) => $this->present($m, $request));

        Audit::record('viewed', $patient, meta: ['section' => 'fotos_videos']);

        return Inertia::render('patients/media', [
            'patient' => PatientPresenter::header($patient),
            'media' => $media,
            'filters' => ['episodio' => (string) ($filters['episodio'] ?? ''), 'tipo' => $filters['tipo'] ?? ''],
            'episodes' => $records->map(fn (ClinicalRecord $r) => ['value' => (string) $r->id, 'label' => $r->shortTitle()]),
            'usedBytes' => (int) $patient->media()->sum('size'),
            'limits' => [
                'imageMb' => (int) config('fisiovida.media.max_image_mb'),
                'videoMb' => (int) config('fisiovida.media.max_video_mb'),
                'maxFiles' => (int) config('fisiovida.media.max_files_per_upload'),
                'accept' => implode(',', [...config('fisiovida.media.image_mimes'), ...config('fisiovida.media.video_mimes'), '.mov']),
            ],
            'can' => [
                'upload' => $request->user()->can('create', [PatientMedia::class, $patient]),
                'hasMediaConsent' => $patient->hasMediaConsent(),
            ],
        ]);
    }

    public function store(Request $request, Patient $patient): RedirectResponse
    {
        Gate::authorize('create', [PatientMedia::class, $patient]);

        $media = config('fisiovida.media');
        $maxKb = max($media['max_image_mb'], $media['max_video_mb']) * 1024;

        $validator = validator($request->all(), [
            'files' => ['required', 'array', 'min:1', 'max:'.$media['max_files_per_upload']],
            'files.*' => ['required', 'file', 'mimetypes:'.implode(',', [...$media['image_mimes'], ...$media['video_mimes']]),
                'extensions:'.implode(',', $media['extensions']), "max:{$maxKb}"],
            'taken_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'clinical_record_id' => ['nullable', 'integer', Rule::exists('clinical_records', 'id')->where('patient_id', $patient->id)->whereNull('deleted_at')],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'files.*.mimetypes' => 'Formato no admitido. Usa JPG, PNG, WebP, MP4, MOV o WebM.',
            'files.*.extensions' => 'Formato no admitido. Usa JPG, PNG, WebP, MP4, MOV o WebM.',
            'taken_on.before_or_equal' => 'La fecha no puede ser futura.',
        ], [
            'files' => 'los archivos',
            'files.*' => 'el archivo',
            'taken_on' => 'la fecha',
            'clinical_record_id' => 'el episodio',
            'description' => 'la descripción',
        ]);

        // Límite distinto para fotos y videos.
        $validator->after(function (Validator $v) use ($request, $media) {
            foreach ((array) $request->file('files', []) as $i => $file) {
                if (! $file instanceof UploadedFile || $v->errors()->has("files.{$i}")) {
                    continue;
                }
                $kind = MediaKind::fromMime((string) $file->getMimeType());
                $limitMb = $kind === MediaKind::Video ? $media['max_video_mb'] : $media['max_image_mb'];
                if ($file->getSize() > $limitMb * 1024 * 1024) {
                    $v->errors()->add("files.{$i}", "«{$file->getClientOriginalName()}» supera el máximo de {$limitMb} MB para ".($kind === MediaKind::Video ? 'videos.' : 'fotos.'));
                }
            }
        });

        $validated = $validator->validate();

        $created = DB::transaction(function () use ($request, $patient, $validated) {
            $ids = [];
            foreach ($request->file('files') as $file) {
                $item = new PatientMedia([
                    'clinical_record_id' => $validated['clinical_record_id'] ?? null,
                    'description' => $validated['description'] ?? null,
                    'taken_on' => $validated['taken_on'],
                ]);
                $item->patient()->associate($patient);
                $item->kind = MediaKind::fromMime((string) $file->getMimeType());
                $item->mime = (string) $file->getMimeType();
                $item->size = (int) $file->getSize();
                $item->original_name = mb_substr($file->getClientOriginalName(), 0, 200);
                $item->path = PrivateFiles::store($file, "patients/{$patient->id}/media");
                $item->thumbnail_status = $item->isImage() ? PatientMedia::THUMB_PENDING : PatientMedia::THUMB_NONE;
                $item->save();
                $ids[] = [$item->id, $item->isImage()];
            }

            return $ids;
        });

        foreach ($created as [$id, $isImage]) {
            if ($isImage) {
                GenerateMediaThumbnail::dispatch($id);
            }
        }

        $count = count($created);

        return back()->with('success', $count === 1 ? 'Archivo subido.' : "{$count} archivos subidos.");
    }

    public function update(Request $request, Patient $patient, PatientMedia $medium): RedirectResponse
    {
        Gate::authorize('update', $medium);

        $validated = $request->validate([
            'taken_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'clinical_record_id' => ['nullable', 'integer', Rule::exists('clinical_records', 'id')->where('patient_id', $patient->id)->whereNull('deleted_at')],
            'description' => ['nullable', 'string', 'max:1000'],
        ], attributes: ['taken_on' => 'la fecha', 'clinical_record_id' => 'el episodio', 'description' => 'la descripción']);

        $medium->fill($validated)->save();

        return back()->with('success', 'Datos del archivo actualizados.');
    }

    public function destroy(Request $request, Patient $patient, PatientMedia $medium): RedirectResponse
    {
        Gate::authorize('delete', $medium);

        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']], attributes: ['reason' => 'el motivo']);

        $medium->forceFill(['deleted_by' => $request->user()->id, 'deletion_reason' => $validated['reason']])->saveQuietly();
        $medium->delete();

        return back()->with('success', 'Archivo eliminado.');
    }

    /** Ver o descargar el original (URL firmada + sesión + Policy, con Range). */
    public function file(Request $request, Patient $patient, PatientMedia $medium): BinaryFileResponse
    {
        Gate::authorize('view', $medium);

        $download = $request->boolean('download');

        // En videos el navegador pide muchos fragmentos: se audita solo el primero.
        $range = (string) $request->header('Range');
        if ($range === '' || str_starts_with($range, 'bytes=0-')) {
            Audit::record($download ? 'downloaded' : 'viewed', $medium);
        }

        return PrivateFiles::response($medium->path, $medium->downloadName(), $medium->mime, $download);
    }

    public function thumbnail(Patient $patient, PatientMedia $medium): BinaryFileResponse
    {
        Gate::authorize('view', $medium);
        abort_unless($medium->hasThumbnail(), 404);

        return PrivateFiles::response($medium->thumbnail_path, "miniatura-{$medium->id}.webp", 'image/webp');
    }

    private function present(PatientMedia $m, Request $request): array
    {
        $params = ['patient' => $m->patient_id, 'medium' => $m->id];

        return [
            'id' => $m->id,
            'kind' => $m->kind->value,
            'mime' => $m->mime,
            'size' => $m->size,
            'taken_on' => $m->taken_on->toDateString(),
            'description' => $m->description,
            'original_name' => $m->original_name,
            'clinical_record_id' => $m->clinical_record_id,
            'episode' => $m->clinicalRecord?->shortTitle(),
            'uploaded_by' => $m->creator?->name,
            'created_at' => $m->created_at?->toIso8601String(),
            'thumbnail_status' => $m->thumbnail_status,
            'thumbnail_url' => $m->hasThumbnail() ? PrivateFiles::signedUrl('patients.media.thumbnail', $params) : null,
            'url' => PrivateFiles::signedUrl('patients.media.file', $params),
            'download_url' => PrivateFiles::signedUrl('patients.media.file', [...$params, 'download' => 1]),
            'can' => [
                'update' => $request->user()->can('update', $m),
                'delete' => $request->user()->can('delete', $m),
            ],
        ];
    }
}
