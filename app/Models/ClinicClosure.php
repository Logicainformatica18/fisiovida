<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAuditColumns;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * Feriado o día de cierre de la clínica.
 *
 * @property CarbonImmutable $date
 */
class ClinicClosure extends Model
{
    use Auditable, HasAuditColumns;

    protected $fillable = ['date', 'reason'];

    /** Se guarda siempre como Y-m-d (el cast "date" guardaría también la hora). */
    protected function date(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? CarbonImmutable::parse($value)->startOfDay() : null,
            set: fn ($value) => CarbonImmutable::parse($value)->toDateString(),
        );
    }
}
