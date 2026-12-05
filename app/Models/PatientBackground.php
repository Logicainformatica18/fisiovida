<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAuditColumns;
use App\Models\Concerns\HasClinicalRevisions;
use Database\Factories\PatientBackgroundFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Antecedentes del paciente (uno por paciente). */
class PatientBackground extends Model
{
    /** @use HasFactory<PatientBackgroundFactory> */
    use Auditable, HasAuditColumns, HasClinicalRevisions, HasFactory;

    public const FIELDS = [
        'personal_history' => 'Antecedentes personales',
        'family_history' => 'Antecedentes familiares',
        'surgical_history' => 'Antecedentes quirúrgicos',
        'allergies' => 'Alergias',
        'current_medication' => 'Medicación actual',
    ];

    protected $fillable = ['personal_history', 'family_history', 'surgical_history', 'allergies', 'current_medication'];

    protected function casts(): array
    {
        return array_fill_keys(array_keys(self::FIELDS), 'encrypted');
    }

    public function revisableFields(): array
    {
        return array_keys(self::FIELDS);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function isEmpty(): bool
    {
        foreach (array_keys(self::FIELDS) as $field) {
            if (filled($this->{$field})) {
                return false;
            }
        }

        return true;
    }
}
