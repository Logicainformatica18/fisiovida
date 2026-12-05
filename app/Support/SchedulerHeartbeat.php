<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * "Latido" del scheduler: lo escribe cada minuto el cron (schedule:run) para que
 * la pantalla Servidor muestre si el cron de Hostinger está funcionando.
 */
class SchedulerHeartbeat
{
    private const KEY = 'scheduler:last_run';

    public static function beat(): void
    {
        Cache::forever(self::KEY, now()->toIso8601String());
    }

    public static function lastRun(): ?CarbonImmutable
    {
        $value = Cache::get(self::KEY);

        return $value ? CarbonImmutable::parse($value) : null;
    }
}
