<?php

namespace App\Support;

/** Lectura del catálogo clínico de config/clinic.php. */
class ClinicalCatalog
{
    /** @return array<string, array{label: string, movements: array<string, array{label: string, normal: array{0:int,1:int}, sided: bool}>}> */
    public static function joints(): array
    {
        return config('clinic.rom', []);
    }

    /** @return array{label: string, normal: array{0:int,1:int}, sided: bool}|null */
    public static function movement(string $joint, string $movement): ?array
    {
        return self::joints()[$joint]['movements'][$movement] ?? null;
    }

    public static function jointLabel(string $joint): string
    {
        return self::joints()[$joint]['label'] ?? $joint;
    }

    public static function movementLabel(string $joint, string $movement): string
    {
        return self::movement($joint, $movement)['label'] ?? $movement;
    }

    /** @return array<string, array{label: string, sided: bool}> */
    public static function muscleGroups(): array
    {
        return config('clinic.muscle_groups', []);
    }

    public static function muscleGroup(string $key): ?array
    {
        return self::muscleGroups()[$key] ?? null;
    }

    public static function muscleLabel(string $key): string
    {
        return self::muscleGroup($key)['label'] ?? $key;
    }

    /** @return array<int, string> */
    public static function strengthGrades(): array
    {
        return config('clinic.strength_grades', []);
    }

    /**
     * Compara con el máximo normal: null (dentro), 'limitado' o 'aumentado'.
     * Tolerancia: max(5°, 10 % del máximo).
     */
    public static function romFlag(string $joint, string $movement, int $degrees): ?string
    {
        $range = self::movement($joint, $movement)['normal'] ?? null;
        if (! $range) {
            return null;
        }

        $max = $range[1];
        $tolerance = max(5, (int) round($max * 0.1));

        return match (true) {
            $degrees < $max - $tolerance => 'limitado',
            $degrees > $max + $tolerance => 'aumentado',
            default => null,
        };
    }

    /** Catálogo para la interfaz. */
    public static function forFrontend(): array
    {
        return [
            'joints' => collect(self::joints())->map(fn ($joint, $key) => [
                'value' => $key,
                'label' => $joint['label'],
                'movements' => collect($joint['movements'])->map(fn ($m, $mKey) => [
                    'value' => $mKey,
                    'label' => $m['label'],
                    'normal' => $m['normal'],
                    'sided' => $m['sided'],
                ])->values()->all(),
            ])->values()->all(),
            'muscleGroups' => collect(self::muscleGroups())->map(fn ($g, $key) => [
                'value' => $key,
                'label' => $g['label'],
                'sided' => $g['sided'],
            ])->values()->all(),
            'strengthGrades' => collect(self::strengthGrades())->map(fn ($label, $grade) => [
                'value' => (string) $grade,
                'label' => "{$grade} · {$label}",
            ])->values()->all(),
        ];
    }
}
