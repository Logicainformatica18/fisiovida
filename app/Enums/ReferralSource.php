<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** ¿Cómo nos conoció? */
enum ReferralSource: string
{
    use HasOptions;

    case Recomendacion = 'recomendacion';
    case RedesSociales = 'redes_sociales';
    case Google = 'google';
    case Medico = 'medico';
    case PasoPorLocal = 'paso_por_local';
    case Otro = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Recomendacion => 'Recomendación',
            self::RedesSociales => 'Redes sociales',
            self::Google => 'Google / internet',
            self::Medico => 'Derivado por un médico',
            self::PasoPorLocal => 'Pasó por el local',
            self::Otro => 'Otro',
        };
    }
}
