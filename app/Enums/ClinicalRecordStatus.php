<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum ClinicalRecordStatus: string
{
    use HasOptions;

    case Abierta = 'abierta';
    case Alta = 'alta';
    case Abandono = 'abandono';

    public function label(): string
    {
        return match ($this) {
            self::Abierta => 'En tratamiento',
            self::Alta => 'Alta',
            self::Abandono => 'Abandono',
        };
    }
}
