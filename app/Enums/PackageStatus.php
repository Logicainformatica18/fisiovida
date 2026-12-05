<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum PackageStatus: string
{
    use HasOptions;

    case Activo = 'activo';
    case Agotado = 'agotado';
    case Vencido = 'vencido';
    case Anulado = 'anulado';

    public function label(): string
    {
        return match ($this) {
            self::Activo => 'Activo',
            self::Agotado => 'Completado',
            self::Vencido => 'Vencido',
            self::Anulado => 'Anulado',
        };
    }
}
