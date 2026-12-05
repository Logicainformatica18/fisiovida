<?php

namespace App\Casts;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Fecha sin hora: se guarda siempre como Y-m-d (el cast "date" de Eloquent
 * guarda Y-m-d H:i:s, lo que rompe comparaciones de fechas en SQLite).
 *
 * @implements CastsAttributes<CarbonImmutable|null, mixed>
 */
class DateOnly implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?CarbonImmutable
    {
        return $value ? CarbonImmutable::parse($value)->startOfDay() : null;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value ? CarbonImmutable::parse($value)->toDateString() : null;
    }
}
