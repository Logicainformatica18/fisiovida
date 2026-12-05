<?php

namespace App\Enums\Concerns;

/** Opciones {value, label} para los selects de la interfaz. */
trait HasOptions
{
    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
