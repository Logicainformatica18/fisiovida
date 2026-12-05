<?php

namespace App\Support;

/** Montos en céntimos (enteros). Entrada de formularios: "120", "120.5" o "120.50". */
class Money
{
    public static function toCents(string|int|float|null $amount): int
    {
        if ($amount === null || $amount === '') {
            return 0;
        }

        $normalized = number_format((float) str_replace(',', '', (string) $amount), 2, '.', '');

        return (int) str_replace('.', '', $normalized);
    }

    public static function toDecimal(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /** "S/ 1,234.50" (para PDFs y textos del servidor). */
    public static function format(int $cents): string
    {
        return 'S/ '.number_format($cents / 100, 2, '.', ',');
    }

    /** Regla de validación para un monto en soles (hasta 2 decimales). */
    public static function rule(int $maxSoles = 99999): array
    {
        return ['numeric', 'decimal:0,2', 'min:0', "max:{$maxSoles}"];
    }
}
