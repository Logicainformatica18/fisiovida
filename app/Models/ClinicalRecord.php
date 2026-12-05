<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\AssessmentType;
use App\Enums\ClinicalRecordStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAuditColumns;
use App\Models\Concerns\HasClinicalRevisions;
use Carbon\CarbonImmutable;
use Database\Factories\ClinicalRecordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Episodio clínico: un motivo de consulta con su diagnóstico, plan y evaluaciones.
 *
 * @property ClinicalRecordStatus $status
 * @property CarbonImmutable $opened_on
 * @property CarbonImmutable|null $closed_on
 */
class ClinicalRecord extends Model
{
    /** @use HasFactory<ClinicalRecordFactory> */
    use Auditable, HasAuditColumns, HasClinicalRevisions, HasFactory, SoftDeletes;

    /** Campos clínicos de texto (cifrados y con historial de cambios). */
    public const TEXT_FIELDS = [
        'chief_complaint' => 'Motivo de consulta',
        'medical_diagnosis' => 'Diagnóstico médico',
        'referring_doctor' => 'Médico derivante',
        'physio_diagnosis' => 'Diagnóstico fisioterapéutico',
        'treatment_goals' => 'Objetivos del tratamiento',
        'treatment_plan' => 'Plan de tratamiento',
        'discharge_notes' => 'Notas de cierre',
    ];

    protected $fillable = [
        'physiotherapist_id', 'opened_on', 'chief_complaint', 'medical_diagnosis', 'referring_doctor',
        'physio_diagnosis', 'treatment_goals', 'treatment_plan',
    ];

    protected function casts(): array
    {
        return [
            ...array_fill_keys(array_keys(self::TEXT_FIELDS), 'encrypted'),
            'status' => ClinicalRecordStatus::class,
            'opened_on' => DateOnly::class,
            'closed_on' => DateOnly::class,
        ];
    }

    public function revisableFields(): array
    {
        return array_keys(self::TEXT_FIELDS);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function physiotherapist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'physiotherapist_id');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    public function progressNotes(): HasMany
    {
        return $this->hasMany(ProgressNote::class);
    }

    public function initialAssessment(): HasOne
    {
        return $this->hasOne(Assessment::class)->where('type', AssessmentType::Inicial->value);
    }

    public function isOpen(): bool
    {
        return $this->status === ClinicalRecordStatus::Abierta;
    }

    /** ¿Es del profesional? (asignado al episodio) */
    public function belongsToUser(User $user): bool
    {
        return $this->physiotherapist_id === $user->id;
    }

    /** Título corto para listas y selects: "05/12/2026 · Lumbalgia…". */
    public function shortTitle(): string
    {
        return $this->opened_on->format('d/m/Y').' · '.mb_strimwidth((string) $this->chief_complaint, 0, 60, '…');
    }
}
