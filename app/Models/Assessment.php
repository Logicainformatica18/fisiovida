<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\AssessmentType;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAuditColumns;
use App\Models\Concerns\HasClinicalRevisions;
use Carbon\CarbonImmutable;
use Database\Factories\AssessmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Evaluación (inicial, reevaluación o alta) con EVA, ROM y fuerza.
 *
 * @property AssessmentType $type
 * @property CarbonImmutable $assessed_on
 */
class Assessment extends Model
{
    /** @use HasFactory<AssessmentFactory> */
    use Auditable, HasAuditColumns, HasClinicalRevisions, HasFactory, SoftDeletes;

    public const TEXT_FIELDS = [
        'pain_location' => 'Localización del dolor',
        'special_tests' => 'Pruebas especiales',
        'observations' => 'Observaciones',
    ];

    /** Campos de mediciones (sus copias anteriores se guardan como revisión). */
    public const MEASUREMENT_FIELDS = [
        'rom_measurements' => 'Mediciones de ROM',
        'strength_measurements' => 'Mediciones de fuerza',
        'pain_score' => 'Dolor (EVA)',
    ];

    protected $fillable = ['type', 'assessed_on', 'assessed_by', 'pain_score', 'pain_location', 'special_tests', 'observations'];

    protected function casts(): array
    {
        return [
            ...array_fill_keys(array_keys(self::TEXT_FIELDS), 'encrypted'),
            'type' => AssessmentType::class,
            'assessed_on' => DateOnly::class,
            'pain_score' => 'integer',
        ];
    }

    public function revisableFields(): array
    {
        return [...array_keys(self::TEXT_FIELDS), 'pain_score'];
    }

    public function clinicalRecord(): BelongsTo
    {
        return $this->belongsTo(ClinicalRecord::class)->withTrashed();
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }

    public function romMeasurements(): HasMany
    {
        return $this->hasMany(AssessmentRomMeasurement::class)->orderBy('id');
    }

    public function strengthMeasurements(): HasMany
    {
        return $this->hasMany(AssessmentStrengthMeasurement::class)->orderBy('id');
    }

    public function belongsToUser(User $user): bool
    {
        return $this->assessed_by === $user->id;
    }

    /** Mediciones como arreglos simples (para comparar y para las revisiones). */
    public function romSnapshot(): array
    {
        return $this->romMeasurements->map(fn (AssessmentRomMeasurement $m) => [
            'joint' => $m->joint, 'movement' => $m->movement, 'side' => $m->side->value, 'mode' => $m->mode->value, 'degrees' => $m->degrees,
        ])->all();
    }

    public function strengthSnapshot(): array
    {
        return $this->strengthMeasurements->map(fn (AssessmentStrengthMeasurement $m) => [
            'muscle_group' => $m->muscle_group, 'side' => $m->side->value, 'grade' => $m->grade,
        ])->all();
    }
}
