<?php

namespace App\Http\Presenters;

use App\Enums\AssessmentType;
use App\Enums\BodySide;
use App\Enums\RomMode;
use App\Models\Assessment;
use App\Models\AssessmentRomMeasurement;
use App\Models\AssessmentStrengthMeasurement;
use App\Models\ClinicalRecord;
use App\Models\PatientBackground;
use App\Models\User;
use App\Support\ClinicalCatalog;

/** Datos de la historia clínica tal como los recibe la interfaz. */
class ClinicalPresenter
{
    public static function background(?PatientBackground $background, User $user): array
    {
        $data = [];
        foreach (array_keys(PatientBackground::FIELDS) as $field) {
            $data[$field] = $background?->{$field};
        }

        return [
            ...$data,
            'exists' => $background !== null,
            'is_empty' => $background === null || $background->isEmpty(),
            'updated_at' => $background?->updated_at?->toIso8601String(),
            'updated_by' => $background?->editor?->name,
            'can_view_revisions' => $background !== null && $user->can('viewRevisions', $background),
            'revisions_url' => $background ? route('patients.history.revisions', [$background->patient_id, 'antecedentes', $background->id]) : null,
        ];
    }

    public static function recordRow(ClinicalRecord $record): array
    {
        return [
            'id' => $record->id,
            'opened_on' => $record->opened_on->toDateString(),
            'closed_on' => $record->closed_on?->toDateString(),
            'chief_complaint' => $record->chief_complaint,
            'physio_diagnosis' => $record->physio_diagnosis,
            'status' => $record->status->value,
            'status_label' => $record->status->label(),
            'physiotherapist' => $record->physiotherapist?->name,
            'assessments_count' => $record->assessments_count ?? $record->assessments->count(),
        ];
    }

    public static function recordDetail(ClinicalRecord $record, User $user): array
    {
        $texts = [];
        foreach (array_keys(ClinicalRecord::TEXT_FIELDS) as $field) {
            $texts[$field] = $record->{$field};
        }

        return [
            ...self::recordRow($record),
            ...$texts,
            'physiotherapist_id' => $record->physiotherapist_id,
            'created_at' => $record->created_at?->toIso8601String(),
            'created_by' => $record->creator?->name,
            'updated_at' => $record->updated_at?->toIso8601String(),
            'updated_by' => $record->editor?->name,
            'revisions_url' => route('patients.history.revisions', [$record->patient_id, 'episodio', $record->id]),
            'can' => [
                'update' => $user->can('update', $record),
                'close' => $user->can('close', $record),
                'reopen' => $user->can('reopen', $record),
                'delete' => $user->can('delete', $record),
                'addEntries' => $user->can('addEntries', $record),
                'viewRevisions' => $user->can('viewRevisions', $record),
            ],
        ];
    }

    public static function assessmentRow(Assessment $assessment): array
    {
        return [
            'id' => $assessment->id,
            'type' => $assessment->type->value,
            'type_label' => $assessment->type->label(),
            'assessed_on' => $assessment->assessed_on->toDateString(),
            'assessor' => $assessment->assessor?->name,
            'pain_score' => $assessment->pain_score,
            'rom_count' => $assessment->romMeasurements->count(),
            'strength_count' => $assessment->strengthMeasurements->count(),
        ];
    }

    public static function assessmentDetail(Assessment $assessment, ?User $user = null): array
    {
        return [
            ...self::assessmentRow($assessment),
            'pain_location' => $assessment->pain_location,
            'special_tests' => $assessment->special_tests,
            'observations' => $assessment->observations,
            'rom' => $assessment->romMeasurements->map(fn (AssessmentRomMeasurement $m) => self::rom($m))->all(),
            'strength' => $assessment->strengthMeasurements->map(fn (AssessmentStrengthMeasurement $m) => self::strength($m))->all(),
            'updated_at' => $assessment->updated_at?->toIso8601String(),
            'updated_by' => $assessment->editor?->name,
            'revisions_url' => route('patients.history.revisions', [$assessment->clinicalRecord->patient_id, 'evaluacion', $assessment->id]),
            'can' => $user ? [
                'update' => $user->can('update', $assessment),
                'delete' => $user->can('delete', $assessment),
                'viewRevisions' => $user->can('viewRevisions', $assessment),
            ] : null,
        ];
    }

    public static function rom(AssessmentRomMeasurement $m): array
    {
        $movement = ClinicalCatalog::movement($m->joint, $m->movement);

        return [
            'joint' => $m->joint,
            'joint_label' => ClinicalCatalog::jointLabel($m->joint),
            'movement' => $m->movement,
            'movement_label' => ClinicalCatalog::movementLabel($m->joint, $m->movement),
            'side' => $m->side->value,
            'side_label' => $m->side->label(),
            'mode' => $m->mode->value,
            'mode_label' => $m->mode->label(),
            'degrees' => $m->degrees,
            'normal' => $movement['normal'] ?? null,
            'flag' => ClinicalCatalog::romFlag($m->joint, $m->movement, $m->degrees),
        ];
    }

    public static function strength(AssessmentStrengthMeasurement $m): array
    {
        return [
            'muscle_group' => $m->muscle_group,
            'muscle_label' => ClinicalCatalog::muscleLabel($m->muscle_group),
            'side' => $m->side->value,
            'side_label' => $m->side->label(),
            'grade' => $m->grade,
        ];
    }

    /** Formulario de evaluación: valores actuales (cadenas para los inputs). */
    public static function assessmentForm(Assessment $assessment): array
    {
        return [
            'type' => $assessment->type->value,
            'assessed_on' => $assessment->assessed_on->toDateString(),
            'pain_score' => $assessment->pain_score === null ? '' : (string) $assessment->pain_score,
            'pain_location' => $assessment->pain_location ?? '',
            'special_tests' => $assessment->special_tests ?? '',
            'observations' => $assessment->observations ?? '',
            'rom' => array_map(fn ($r) => [...$r, 'degrees' => (string) $r['degrees']], $assessment->romSnapshot()),
            'strength' => array_map(fn ($r) => [...$r, 'grade' => (string) $r['grade']], $assessment->strengthSnapshot()),
        ];
    }

    public static function assessmentOptions(): array
    {
        return [
            'types' => AssessmentType::options(),
            'sides' => array_values(array_filter(BodySide::options(), fn ($o) => $o['value'] !== BodySide::NoAplica->value)),
            'modes' => RomMode::options(),
            ...ClinicalCatalog::forFrontend(),
        ];
    }

    /** Profesionales para asignar un episodio (solo el admin elige). */
    public static function physiotherapistOptions(?ClinicalRecord $record = null): array
    {
        return User::query()
            ->where('attends_patients', true)
            ->where(fn ($q) => $q->where('is_active', true)->when($record, fn ($q) => $q->orWhere('id', $record->physiotherapist_id)))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $u) => ['value' => (string) $u->id, 'label' => $u->name])
            ->all();
    }
}
