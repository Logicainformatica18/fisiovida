<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum BodySide: string
{
    use HasOptions;

    case Izquierdo = 'izquierdo';
    case Derecho = 'derecho';
    case NoAplica = 'no_aplica';

    public function label(): string
    {
        return match ($this) {
            self::Izquierdo => 'Izquierdo',
            self::Derecho => 'Derecho',
            self::NoAplica => '—',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Izquierdo => 'Izq.',
            self::Derecho => 'Der.',
            self::NoAplica => '—',
        };
    }
}
