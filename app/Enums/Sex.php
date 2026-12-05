<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum Sex: string
{
    use HasOptions;

    case Femenino = 'F';
    case Masculino = 'M';
    case Otro = 'X';

    public function label(): string
    {
        return match ($this) {
            self::Femenino => 'Femenino',
            self::Masculino => 'Masculino',
            self::Otro => 'Otro / prefiere no decir',
        };
    }
}
