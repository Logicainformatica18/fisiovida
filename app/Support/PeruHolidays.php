<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** Feriados nacionales del Perú para un año dado. */
class PeruHolidays
{
    /** @return array<string, string> fecha Y-m-d => motivo, ordenado por fecha */
    public static function forYear(int $year): array
    {
        $holidays = [];

        foreach (config('fisiovida.national_holidays') as $monthDay => $reason) {
            $holidays["{$year}-{$monthDay}"] = $reason;
        }

        $easter = self::easterSunday($year);
        $holidays[$easter->subDays(3)->toDateString()] = 'Jueves Santo';
        $holidays[$easter->subDays(2)->toDateString()] = 'Viernes Santo';

        ksort($holidays);

        return $holidays;
    }

    /**
     * Domingo de Pascua (algoritmo gregoriano anónimo). No usa easter_date()
     * porque la extensión calendar no siempre está disponible en hosting compartido.
     */
    public static function easterSunday(int $year): CarbonImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return CarbonImmutable::create($year, $month, $day);
    }
}
