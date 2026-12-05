<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum Role: string
{
    use HasOptions;

    case Admin = 'admin';
    case Fisioterapeuta = 'fisioterapeuta';
    case Recepcion = 'recepcion';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Fisioterapeuta => 'Fisioterapeuta',
            self::Recepcion => 'Recepción',
        };
    }
}
