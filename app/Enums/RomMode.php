<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum RomMode: string
{
    use HasOptions;

    case Activo = 'activo';
    case Pasivo = 'pasivo';

    public function label(): string
    {
        return match ($this) {
            self::Activo => 'Activo',
            self::Pasivo => 'Pasivo',
        };
    }
}
