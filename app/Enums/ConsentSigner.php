<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** Quién firma el consentimiento. */
enum ConsentSigner: string
{
    use HasOptions;

    case Paciente = 'paciente';
    case Apoderado = 'apoderado';

    public function label(): string
    {
        return match ($this) {
            self::Paciente => 'El paciente',
            self::Apoderado => 'El apoderado',
        };
    }
}
