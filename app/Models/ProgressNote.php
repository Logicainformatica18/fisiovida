<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAuditColumns;
use App\Models\Concerns\HasClinicalRevisions;
use Carbon\CarbonImmutable;
use Database\Factories\ProgressNoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Nota de evolución SOAP de una sesión.
 *
 * @property CarbonImmutable $noted_on
 */
class ProgressNote extends Model
{
    /** @use HasFactory<ProgressNoteFactory> */
    use Auditable, HasAuditColumns, HasClinicalRevisions, HasFactory, SoftDeletes;

    public const TEXT_FIELDS = [
        'subjective' => 'S · Subjetivo',
        'objective' => 'O · Objetivo',
        'assessment' => 'A · Análisis',
        'plan' => 'P · Plan',
    ];

    protected $fillable = ['noted_on', 'pain_score', 'subjective', 'objective', 'assessment', 'plan'];

    protected function casts(): array
    {
        return [
            ...array_fill_keys(array_keys(self::TEXT_FIELDS), 'encrypted'),
            'noted_on' => DateOnly::class,
            'pain_score' => 'integer',
        ];
    }

    public function revisableFields(): array
    {
        return [...array_keys(self::TEXT_FIELDS), 'pain_score'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function clinicalRecord(): BelongsTo
    {
        return $this->belongsTo(ClinicalRecord::class)->withTrashed();
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function belongsToUser(User $user): bool
    {
        return $this->author_id === $user->id;
    }
}
