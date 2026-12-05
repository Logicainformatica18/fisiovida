<?php

namespace App\Enums;

enum Role: string
{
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

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $role) => ['value' => $role->value, 'label' => $role->label()], self::cases());
    }
}
