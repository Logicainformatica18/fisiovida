<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAuditColumns;
use Carbon\CarbonImmutable;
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

    protected function casts(): array
    {
        return [
            'date' => DateOnly::class,
        ];
    }
}
