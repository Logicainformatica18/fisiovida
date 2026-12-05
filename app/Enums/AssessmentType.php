<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum AssessmentType: string
{
    use HasOptions;

    case Inicial = 'inicial';
    case Reevaluacion = 'reevaluacion';
    case Alta = 'alta';

    public function label(): string
    {
        return match ($this) {
            self::Inicial => 'Evaluación inicial',
            self::Reevaluacion => 'Reevaluación',
            self::Alta => 'Evaluación de alta',
        };
    }
}
