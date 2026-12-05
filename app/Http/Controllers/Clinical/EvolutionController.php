<?php

namespace App\Http\Controllers\Clinical;

use App\Http\Controllers\Controller;
use App\Http\Presenters\PatientPresenter;
use App\Models\ClinicalRecord;
use App\Models\Patient;
use App\Models\ProgressNote;
use App\Support\Audit;
use App\Support\EvolutionData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Pestaña Evolución: notas SOAP, gráficos y comparación por episodio. */
class EvolutionController extends Controller
{
    public function index(Request $request, Patient $patient): Response
    {
        Gate::authorize('viewAny', ClinicalRecord::class);

        $patient->load('latestConsent');
        $records = $patient->clinicalRecords()
            ->orderByRaw("case when status = 'abierta' then 0 else 1 end")
            ->orderByDesc('opened_on')->orderByDesc('id')
            ->get();

        $selected = $records->firstWhere('id', (int) $request->query('episodio')) ?? $records->first();

        Audit::record('viewed', $patient, meta: ['section' => 'evolucion']);

        $notes = $selected
            ? $selected->progressNotes()->with(['author:id,name', 'clinicalRecord'])->orderByDesc('noted_on')->orderByDesc('id')->get()
            : collect();

        return Inertia::render('patients/evolution', [
            'patient' => PatientPresenter::header($patient),
            'episodes' => $records->map(fn (ClinicalRecord $r) => ['value' => (string) $r->id, 'label' => $r->shortTitle().' · '.$r->status->label()]),
            'episode' => $selected ? [
                'id' => $selected->id,
                'opened_on' => $selected->opened_on->toDateString(),
                'status_label' => $selected->status->label(),
                'is_open' => $selected->isOpen(),
            ] : null,
            'data' => $selected ? EvolutionData::forRecord($selected) : null,
            'notes' => $notes->map(fn (ProgressNote $n) => [
                'id' => $n->id,
                'noted_on' => $n->noted_on->toDateString(),
                'author' => $n->author?->name,
                'pain_score' => $n->pain_score,
                'subjective' => $n->subjective,
                'objective' => $n->objective,
                'assessment' => $n->assessment,
                'plan' => $n->plan,
                'updated_at' => $n->updated_at?->toIso8601String(),
                'created_at' => $n->created_at?->toIso8601String(),
                'revisions_url' => route('patients.history.revisions', [$patient->id, 'nota', $n->id]),
                'can' => [
                    'update' => $request->user()->can('update', $n),
                    'delete' => $request->user()->can('delete', $n),
                    'viewRevisions' => $request->user()->can('viewRevisions', $n),
                ],
            ]),
            'labels' => ProgressNote::TEXT_FIELDS,
            'can' => ['addNote' => $selected ? $request->user()->can('addEntries', $selected) : false],
        ]);
    }

    public function storeNote(Request $request, Patient $patient, ClinicalRecord $clinicalRecord): RedirectResponse
    {
        Gate::authorize('addEntries', $clinicalRecord);

        $note = $clinicalRecord->progressNotes()->make($this->validated($request, $clinicalRecord));
        $note->patient_id = $patient->id;
        $note->author_id = $request->user()->id;
        $note->save();

        return to_route('patients.evolution.index', [$patient, 'episodio' => $clinicalRecord->id])->with('success', 'Nota de evolución registrada.');
    }

    public function updateNote(Request $request, Patient $patient, ClinicalRecord $clinicalRecord, ProgressNote $progressNote): RedirectResponse
    {
        Gate::authorize('update', $progressNote);

        $progressNote->fill($this->validated($request, $clinicalRecord))->save();

        return to_route('patients.evolution.index', [$patient, 'episodio' => $clinicalRecord->id])->with('success', 'Nota actualizada.');
    }

    public function destroyNote(Request $request, Patient $patient, ClinicalRecord $clinicalRecord, ProgressNote $progressNote): RedirectResponse
    {
        Gate::authorize('delete', $progressNote);

        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']], attributes: ['reason' => 'el motivo']);

        $progressNote->forceFill(['deleted_by' => $request->user()->id, 'deletion_reason' => $validated['reason']])->saveQuietly();
        $progressNote->delete();

        return to_route('patients.evolution.index', [$patient, 'episodio' => $clinicalRecord->id])->with('success', 'Nota eliminada.');
    }

    private function validated(Request $request, ClinicalRecord $record): array
    {
        $text = ['nullable', 'string', 'max:5000'];

        return $request->validate([
            'noted_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:'.$record->opened_on->toDateString()],
            'pain_score' => ['nullable', 'integer', 'between:0,10'],
            'subjective' => [...$text, 'required_without_all:objective,assessment,plan'],
            'objective' => $text,
            'assessment' => $text,
            'plan' => $text,
        ], [
            'subjective.required_without_all' => 'Escribe al menos una sección de la nota (S, O, A o P).',
            'noted_on.after_or_equal' => 'La fecha no puede ser anterior al inicio del episodio.',
            'noted_on.before_or_equal' => 'La fecha no puede ser futura.',
        ], ['noted_on' => 'la fecha', 'pain_score' => 'el dolor (EVA)']);
    }
}
