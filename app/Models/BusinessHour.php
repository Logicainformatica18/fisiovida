<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;

/** Horario de atención semanal (day_of_week ISO: 1 = lunes … 7 = domingo). */
class BusinessHour extends Model
{
    use Auditable, HasAuditColumns;

    public const DAY_NAMES = [
        1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves',
        5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo',
    ];

    protected $fillable = ['day_of_week', 'is_open', 'opens_at', 'closes_at'];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'is_open' => 'boolean',
        ];
    }

    /** Hora en formato HH:MM (la BD guarda HH:MM:SS). */
    public static function shortTime(?string $time): ?string
    {
        return $time === null ? null : substr($time, 0, 5);
    }
}
