<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum DocumentType: string
{
    use HasOptions;

    case Dni = 'dni';
    case Ce = 'ce';
    case Pasaporte = 'pasaporte';

    public function label(): string
    {
        return match ($this) {
            self::Dni => 'DNI',
            self::Ce => 'Carné de extranjería',
            self::Pasaporte => 'Pasaporte',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Dni => 'DNI',
            self::Ce => 'CE',
            self::Pasaporte => 'Pasaporte',
        };
    }

    /** Formato del número (ya en mayúsculas y sin espacios). */
    public function pattern(): string
    {
        return match ($this) {
            self::Dni => '/^\d{8}$/',
            self::Ce => '/^[A-Z0-9]{9,12}$/',
            self::Pasaporte => '/^[A-Z0-9]{6,12}$/',
        };
    }

    public function formatHint(): string
    {
        return match ($this) {
            self::Dni => 'El DNI debe tener exactamente 8 dígitos.',
            self::Ce => 'El carné de extranjería debe tener entre 9 y 12 letras o números.',
            self::Pasaporte => 'El pasaporte debe tener entre 6 y 12 letras o números.',
        };
    }
}
