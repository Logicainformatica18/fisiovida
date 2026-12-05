<?php

namespace App\Http\Controllers\Clinical;

use App\Enums\ClinicalRecordStatus;
use App\Http\Controllers\Controller;
use App\Http\Presenters\ClinicalPresenter;
use App\Http\Presenters\PatientPresenter;
use App\Http\Requests\Clinical\ClinicalRecordRequest;
use App\Models\Assessment;
use App\Models\ClinicalRecord;
use App\Models\Patient;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Episodios clínicos. */
class ClinicalRecordController extends Controller
{
    public function create(Request $request, Patient $patient): Response
    {
        Gate::authorize('create', [ClinicalRecord::class, $patient]);

        return $this->form($request, $patient, null);
    }

    public function store(ClinicalRecordRequest $request, Patient $patient): RedirectResponse
    {
        Gate::authorize('create', [ClinicalRecord::class, $patient]);

        $record = $patient->clinicalRecords()->create($request->recordData());

        return redirect()->route('patients.history.records.show', [$patient, $record])
            ->with('success', 'Episodio clínico abierto. Registra la evaluación inicial.');
    }

    public function show(Request $request, Patient $patient, ClinicalRecord $clinicalRecord): Response
    {
        Gate::authorize('view', $clinicalRecord);

        $patient->load('latestConsent');
        $clinicalRecord->load(['physiotherapist:id,name', 'creator:id,name', 'editor:id,name',
            'assessments' => fn ($q) => $q->orderBy('assessed_on')->orderBy('id'),
            'assessments.assessor:id,name', 'assessments.romMeasurements', 'assessments.strengthMeasurements']);

        Audit::record('viewed', $clinicalRecord);

        return Inertia::render('patients/history/record-show', [
            'patient' => PatientPresenter::header($patient),
            'record' => ClinicalPresenter::recordDetail($clinicalRecord, $request->user()),
            'labels' => ClinicalRecord::TEXT_FIELDS,
            'assessments' => $clinicalRecord->assessments->map(fn (Assessment $a) => ClinicalPresenter::assessmentRow($a)),
            'statuses' => array_values(array_filter(ClinicalRecordStatus::options(), fn ($o) => $o['value'] !== 'abierta')),
        ]);
    }

    public function edit(Request $request, Patient $patient, ClinicalRecord $clinicalRecord): Response
    {
        Gate::authorize('update', $clinicalRecord);

        return $this->form($request, $patient, $clinicalRecord);
    }

    public function update(ClinicalRecordRequest $request, Patient $patient, ClinicalRecord $clinicalRecord): RedirectResponse
    {
        Gate::authorize('update', $clinicalRecord);

        $clinicalRecord->fill($request->recordData($clinicalRecord))->save();

        return redirect()->route('patients.history.records.show', [$patient, $clinicalRecord])->with('success', 'Episodio actualizado.');
    }

    /** Dar de alta o marcar abandono. */
    public function close(Request $request, Patient $patient, ClinicalRecord $clinicalRecord): RedirectResponse
    {
        Gate::authorize('close', $clinicalRecord);

        $validated = $request->validate([
            'status' => ['required', Rule::in([ClinicalRecordStatus::Alta->value, ClinicalRecordStatus::Abandono->value])],
            'closed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:'.$clinicalRecord->opened_on->toDateString()],
            'discharge_notes' => ['nullable', 'string', 'max:5000'],
        ], [
            'closed_on.after_or_equal' => 'La fecha de cierre no puede ser anterior al inicio del episodio.',
            'closed_on.before_or_equal' => 'La fecha de cierre no puede ser futura.',
        ], ['status' => 'el motivo de cierre', 'closed_on' => 'la fecha de cierre', 'discharge_notes' => 'las notas']);

        $clinicalRecord->forceFill($validated)->save();

        return back()->with('success', $clinicalRecord->status === ClinicalRecordStatus::Alta ? 'Paciente dado de alta en este episodio.' : 'Episodio marcado como abandono.');
    }

    public function reopen(Patient $patient, ClinicalRecord $clinicalRecord): RedirectResponse
    {
        Gate::authorize('reopen', $clinicalRecord);

        $clinicalRecord->forceFill(['status' => ClinicalRecordStatus::Abierta, 'closed_on' => null])->save();

        return back()->with('success', 'Episodio reabierto.');
    }

    public function destroy(Request $request, Patient $patient, ClinicalRecord $clinicalRecord): RedirectResponse
    {
        Gate::authorize('delete', $clinicalRecord);

        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']], attributes: ['reason' => 'el motivo']);

        $clinicalRecord->forceFill(['deleted_by' => $request->user()->id, 'deletion_reason' => $validated['reason']])->saveQuietly();
        $clinicalRecord->delete();

        return redirect()->route('patients.history.index', $patient)->with('success', 'Episodio eliminado.');
    }

    private function form(Request $request, Patient $patient, ?ClinicalRecord $record): Response
    {
        $patient->load('latestConsent');

        return Inertia::render('patients/history/record-form', [
            'patient' => PatientPresenter::header($patient),
            'record' => $record ? [
                'id' => $record->id,
                'physiotherapist_id' => (string) $record->physiotherapist_id,
                'opened_on' => $record->opened_on->toDateString(),
                ...collect(ClinicalRecord::TEXT_FIELDS)->except('discharge_notes')->map(fn ($l, $f) => $record->{$f} ?? '')->all(),
            ] : null,
            'labels' => ClinicalRecord::TEXT_FIELDS,
            'physiotherapists' => $request->user()->isAdmin() ? ClinicalPresenter::physiotherapistOptions($record) : null,
            'defaultPhysiotherapistId' => $request->user()->attends_patients ? (string) $request->user()->id : '',
        ]);
    }
}
