<?php

namespace App\Support;

use App\Models\ClinicSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Configuración de la clínica: valores por defecto de config/fisiovida.php
 * sobrescritos por lo guardado en la tabla clinic_settings (con caché).
 */
class ClinicSettings
{
    private const CACHE_KEY = 'clinic_settings';

    private const INTEGER_KEYS = ['default_appointment_minutes', 'active_patient_days'];

    /** @return array<string, mixed> */
    public static function all(): array
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, fn () => ClinicSetting::query()->pluck('value', 'key')->all());

        $values = [];
        foreach (config('fisiovida.clinic_defaults') as $key => $default) {
            $value = array_key_exists($key, $stored) ? $stored[$key] : $default;
            $values[$key] = in_array($key, self::INTEGER_KEYS, true) && $value !== null ? (int) $value : $value;
        }

        return $values;
    }

    public static function get(string $key): mixed
    {
        return self::all()[$key] ?? null;
    }

    /**
     * Guarda los valores indicados y registra en auditoría los nombres de los que cambiaron.
     *
     * @param  array<string, mixed>  $values
     * @return list<string> claves modificadas
     */
    public static function set(array $values): array
    {
        $current = self::all();
        $changed = [];

        DB::transaction(function () use ($values, $current, &$changed) {
            foreach ($values as $key => $value) {
                if (! array_key_exists($key, $current)) {
                    continue;
                }

                $value = $value === '' ? null : $value;
                if ((string) $current[$key] === (string) $value) {
                    continue;
                }

                ClinicSetting::updateOrCreate(['key' => $key], ['value' => $value]);
                $changed[] = $key;
            }
        });

        Cache::forget(self::CACHE_KEY);

        if ($changed !== []) {
            Audit::record('updated', 'clinic_settings', $changed);
        }

        return $changed;
    }
}
