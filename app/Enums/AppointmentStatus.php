<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum AppointmentStatus: string
{
    use HasOptions;

    case Programada = 'programada';
    case Confirmada = 'confirmada';
    case Atendida = 'atendida';
    case NoAsistio = 'no_asistio';
    case Cancelada = 'cancelada';

    public function label(): string
    {
        return match ($this) {
            self::Programada => 'Programada',
            self::Confirmada => 'Confirmada',
            self::Atendida => 'Atendida',
            self::NoAsistio => 'No asistió',
            self::Cancelada => 'Cancelada',
        };
    }

    /** ¿Ocupa el horario? Solo la cancelada lo libera. */
    public function blocksTime(): bool
    {
        return $this !== self::Cancelada;
    }

    /** ¿Genera cargo? La inasistencia y la cancelación no se cobran. */
    public function isChargeable(): bool
    {
        return ! in_array($this, [self::NoAsistio, self::Cancelada], true);
    }
}
