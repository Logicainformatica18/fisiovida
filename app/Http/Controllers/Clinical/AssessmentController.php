<?php

namespace App\Http\Controllers\Clinical;

use App\Enums\AssessmentType;
use App\Http\Controllers\Controller;
use App\Http\Presenters\ClinicalPresenter;
use App\Http\Presenters\PatientPresenter;
use App\Http\Requests\Clinical\AssessmentRequest;
use App\Models\Assessment;
use App\Models\ClinicalRecord;
use App\Models\Patient;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Evaluaciones de un episodio (EVA, ROM y fuerza). */
class AssessmentController extends Controller
{
    public function create(Patient $patient, ClinicalRecord $clinicalRecord): Response
    {
        Gate::authorize('addEntries', $clinicalRecord);

        $hasInitial = $clinicalRecord->assessments()->where('type', AssessmentType::Inicial->value)->exists();

        return $this->form($patient, $clinicalRecord, null, [
            'type' => $hasInitial ? AssessmentType::Reevaluacion->value : AssessmentType::Inicial->value,
            'assessed_on' => today()->toDateString(),
            'pain_score' => '',
            'pain_location' => '',
            'special_tests' => '',
            'observations' => '',
            'rom' => [],
            'strength' => [],
        ]);
    }

    public function store(AssessmentRequest $request, Patient $patient, ClinicalRecord $clinicalRecord): RedirectResponse
    {
        Gate::authorize('addEntries', $clinicalRecord);

        $assessment = DB::transaction(function () use ($request, $clinicalRecord) {
            $assessment = $clinicalRecord->assessments()->make($request->assessmentData());
            $assessment->assessed_by = $request->user()->id;
            $assessment->save();

            $assessment->romMeasurements()->createMany($request->romRows());
            $assessment->strengthMeasurements()->createMany($request->strengthRows());

            return $assessment;
        });

        return redirect()->route('patients.history.assessments.show', [$patient, $clinicalRecord, $assessment])
            ->with('success', 'Evaluación registrada.');
    }

    public function show(Request $request, Patient $patient, ClinicalRecord $clinicalRecord, Assessment $assessment): Response
    {
        Gate::authorize('view', $assessment);

        $patient->load('latestConsent');
        $assessment->load(['assessor:id,name', 'editor:id,name', 'romMeasurements', 'strengthMeasurements', 'clinicalRecord']);

        Audit::record('viewed', $assessment);

        return Inertia::render('patients/history/assessment-show', [
            'patient' => PatientPresenter::header($patient),
            'record' => ['id' => $clinicalRecord->id, 'title' => $clinicalRecord->shortTitle(), 'status_label' => $clinicalRecord->status->label()],
            'assessment' => ClinicalPresenter::assessmentDetail($assessment, $request->user()),
        ]);
    }

    public function edit(Patient $patient, ClinicalRecord $clinicalRecord, Assessment $assessment): Response
    {
        Gate::authorize('update', $assessment);

        $assessment->load(['romMeasurements', 'strengthMeasurements']);

        return $this->form($patient, $clinicalRecord, $assessment, ClinicalPresenter::assessmentForm($assessment));
    }

    public function update(AssessmentRequest $request, Patient $patient, ClinicalRecord $clinicalRecord, Assessment $assessment): RedirectResponse
    {
        Gate::authorize('update', $assessment);

        DB::transaction(function () use ($request, $assessment) {
            $assessment->load(['romMeasurements', 'strengthMeasurements']);
            $oldRom = $assessment->romSnapshot();
            $oldStrength = $assessment->strengthSnapshot();
            $newRom = $request->romRows();
            $newStrength = $request->strengthRows();

            $assessment->fill($request->assessmentData())->save();

            $changed = [];
            if ($oldRom !== $newRom) {
                $assessment->recordRevision('rom_measurements', $oldRom);
                $assessment->romMeasurements()->delete();
                $assessment->romMeasurements()->createMany($newRom);
                $changed[] = 'rom_measurements';
            }
            if ($oldStrength !== $newStrength) {
                $assessment->recordRevision('strength_measurements', $oldStrength);
                $assessment->strengthMeasurements()->delete();
                $assessment->strengthMeasurements()->createMany($newStrength);
                $changed[] = 'strength_measurements';
            }

            if ($changed !== []) {
                $assessment->touch();
                Audit::record('updated', $assessment, $changed);
            }
        });

        return redirect()->route('patients.history.assessments.show', [$patient, $clinicalRecord, $assessment])
            ->with('success', 'Evaluación actualizada.');
    }

    public function destroy(Request $request, Patient $patient, ClinicalRecord $clinicalRecord, Assessment $assessment): RedirectResponse
    {
        Gate::authorize('delete', $assessment);

        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']], attributes: ['reason' => 'el motivo']);

        $assessment->forceFill(['deleted_by' => $request->user()->id, 'deletion_reason' => $validated['reason']])->saveQuietly();
        $assessment->delete();

        return redirect()->route('patients.history.records.show', [$patient, $clinicalRecord])->with('success', 'Evaluación eliminada.');
    }

    private function form(Patient $patient, ClinicalRecord $record, ?Assessment $assessment, array $values): Response
    {
        $patient->load('latestConsent');

        return Inertia::render('patients/history/assessment-form', [
            'patient' => PatientPresenter::header($patient),
            'record' => ['id' => $record->id, 'title' => $record->shortTitle(), 'opened_on' => $record->opened_on->toDateString()],
            'assessmentId' => $assessment?->id,
            'values' => $values,
            'options' => ClinicalPresenter::assessmentOptions(),
        ]);
    }
}
