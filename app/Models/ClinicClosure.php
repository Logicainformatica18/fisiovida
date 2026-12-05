<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;

/** Feriado o día de cierre de la clínica. */
class ClinicClosure extends Model
{
    use Auditable, HasAuditColumns;

    protected $fillable = ['date', 'reason'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }
}
