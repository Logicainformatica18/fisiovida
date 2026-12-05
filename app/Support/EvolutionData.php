<?php

namespace App\Support;

use App\Enums\AssessmentType;
use App\Enums\BodySide;
use App\Enums\RomMode;
use App\Models\Assessment;
use App\Models\ClinicalRecord;
use App\Models\ProgressNote;
use Illuminate\Support\Collection;

/**
 * Series para los gráficos de evolución y la comparación inicial vs. última.
 * Usa solo mediciones (números), nunca texto clínico.
 */
class EvolutionData
{
    /**
     * @param  Collection<int, Assessment>  $assessments  ordenadas por fecha
     * @param  Collection<int, ProgressNote>  $notes
     */
    public static function build(Collection $assessments, Collection $notes): array
    {
        return [
            'pain' => self::pain($assessments, $notes),
            'rom' => self::rom($assessments),
            'strength' => self::strength($assessments),
            'comparison' => self::comparison($assessments),
        ];
    }

    public static function forRecord(ClinicalRecord $record): array
    {
        $assessments = $record->assessments()
            ->with(['romMeasurements', 'strengthMeasurements'])
            ->orderBy('assessed_on')->orderBy('id')->get();
        $notes = $record->progressNotes()->orderBy('noted_on')->orderBy('id')->get(['id', 'noted_on', 'pain_score']);

        return self::build($assessments, $notes);
    }

    private static function pain(Collection $assessments, Collection $notes): array
    {
        $points = collect();

        foreach ($assessments as $a) {
            if ($a->pain_score !== null) {
                $points->push(['date' => $a->assessed_on->toDateString(), 'value' => $a->pain_score, 'source' => $a->type->label(), 'order' => 0]);
            }
        }
        foreach ($notes as $n) {
            if ($n->pain_score !== null) {
                $points->push(['date' => $n->noted_on->toDateString(), 'value' => $n->pain_score, 'source' => 'Nota SOAP', 'order' => 1]);
            }
        }

        return $points->sortBy([['date', 'asc'], ['order', 'asc']])
            ->map(fn ($p) => collect($p)->except('order')->all())
            ->values()->all();
    }

    /** Una serie por articulación + movimiento + modo; puntos con izquierdo/derecho/valor. */
    private static function rom(Collection $assessments): array
    {
        $series = [];

        foreach ($assessments as $a) {
            $date = $a->assessed_on->toDateString();
            foreach ($a->romMeasurements as $m) {
                $key = "{$m->joint}|{$m->movement}|{$m->mode->value}";
                $movement = ClinicalCatalog::movement($m->joint, $m->movement);
                $series[$key] ??= [
                    'key' => $key,
                    'label' => ClinicalCatalog::jointLabel($m->joint).' · '.ClinicalCatalog::movementLabel($m->joint, $m->movement).' ('.mb_strtolower($m->mode->label()).')',
                    'normal' => $movement['normal'] ?? null,
                    'points' => [],
                ];
                $series[$key]['points'][$date]['date'] = $date;
                $series[$key]['points'][$date][self::sideKey($m->side)] = $m->degrees;
            }
        }

        return self::finish($series);
    }

    private static function strength(Collection $assessments): array
    {
        $series = [];

        foreach ($assessments as $a) {
            $date = $a->assessed_on->toDateString();
            foreach ($a->strengthMeasurements as $m) {
                $key = $m->muscle_group;
                $series[$key] ??= ['key' => $key, 'label' => ClinicalCatalog::muscleLabel($m->muscle_group), 'points' => []];
                $series[$key]['points'][$date]['date'] = $date;
                $series[$key]['points'][$date][self::sideKey($m->side)] = $m->grade;
            }
        }

        return self::finish($series);
    }

    private static function sideKey(BodySide $side): string
    {
        return match ($side) {
            BodySide::Izquierdo => 'izquierdo',
            BodySide::Derecho => 'derecho',
            BodySide::NoAplica => 'valor',
        };
    }

    private static function finish(array $series): array
    {
        return collect($series)
            ->map(function ($s) {
                $s['points'] = array_values($s['points']);
                $sides = collect($s['points'])->flatMap(fn ($p) => array_keys($p))->unique()->diff(['date'])->values()->all();
                $s['sides'] = array_values(array_intersect(['izquierdo', 'derecho', 'valor'], $sides));

                return $s;
            })
            ->sortBy('label')
            ->values()
            ->all();
    }

    /** Evaluación inicial (o la primera) frente a la más reciente. */
    private static function comparison(Collection $assessments): ?array
    {
        if ($assessments->count() < 2) {
            return null;
        }

        $initial = $assessments->firstWhere('type', AssessmentType::Inicial) ?? $assessments->first();
        $last = $assessments->reject(fn (Assessment $a) => $a->is($initial))->last();
        if (! $last) {
            return null;
        }

        $rom = [];
        foreach ([[$initial, 'initial'], [$last, 'last']] as [$a, $slot]) {
            foreach ($a->romMeasurements as $m) {
                $key = "{$m->joint}|{$m->movement}|{$m->side->value}|{$m->mode->value}";
                $rom[$key] ??= [
                    'label' => ClinicalCatalog::jointLabel($m->joint).' · '.ClinicalCatalog::movementLabel($m->joint, $m->movement),
                    'side' => $m->side->label(),
                    'mode' => $m->mode === RomMode::Activo ? 'A' : 'P',
                    'normal_max' => ClinicalCatalog::movement($m->joint, $m->movement)['normal'][1] ?? null,
                    'initial' => null,
                    'last' => null,
                ];
                $rom[$key][$slot] = $m->degrees;
            }
        }

        $strength = [];
        foreach ([[$initial, 'initial'], [$last, 'last']] as [$a, $slot]) {
            foreach ($a->strengthMeasurements as $m) {
                $key = "{$m->muscle_group}|{$m->side->value}";
                $strength[$key] ??= ['label' => ClinicalCatalog::muscleLabel($m->muscle_group), 'side' => $m->side->label(), 'initial' => null, 'last' => null];
                $strength[$key][$slot] = $m->grade;
            }
        }

        return [
            'initial' => ['date' => $initial->assessed_on->toDateString(), 'label' => $initial->type->label()],
            'last' => ['date' => $last->assessed_on->toDateString(), 'label' => $last->type->label()],
            'pain' => ['initial' => $initial->pain_score, 'last' => $last->pain_score],
            'rom' => collect($rom)->sortBy('label')->values()->all(),
            'strength' => collect($strength)->sortBy('label')->values()->all(),
        ];
    }
}
