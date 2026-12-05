<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum DiscountType: string
{
    use HasOptions;

    case Porcentaje = 'porcentaje';
    case Monto = 'monto';

    public function label(): string
    {
        return match ($this) {
            self::Porcentaje => 'Porcentaje (%)',
            self::Monto => 'Monto fijo (S/)',
        };
    }

    /** Monto a descontar (céntimos) sobre una base, nunca mayor que la base. */
    public function amountFor(int $value, int $baseCents): int
    {
        $amount = match ($this) {
            self::Porcentaje => (int) round($baseCents * $value / 100),
            self::Monto => $value,
        };

        return max(0, min($amount, $baseCents));
    }

    public function describe(int $value): string
    {
        return $this === self::Porcentaje ? "{$value} %" : 'S/ '.number_format($value / 100, 2, '.', ',');
    }
}
