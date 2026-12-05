<?php

namespace App\Http\Requests\Clinical;

use App\Enums\AssessmentType;
use App\Enums\BodySide;
use App\Enums\RomMode;
use App\Models\Assessment;
use App\Models\ClinicalRecord;
use App\Support\ClinicalCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Evaluación con EVA, ROM y fuerza. Valida las claves contra config/clinic.php. */
class AssessmentRequest extends FormRequest
{
    public const MAX_ROWS = 60;

    public function authorize(): bool
    {
        $assessment = $this->route('assessment');

        return $assessment
            ? $this->user()->can('update', $assessment)
            : $this->user()->can('addEntries', $this->route('clinicalRecord'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'rom' => array_values((array) $this->input('rom', [])),
            'strength' => array_values((array) $this->input('strength', [])),
        ]);
    }

    public function rules(): array
    {
        /** @var ClinicalRecord $record */
        $record = $this->route('clinicalRecord');
        $text = ['nullable', 'string', 'max:5000'];

        return [
            'type' => ['required', Rule::enum(AssessmentType::class)],
            'assessed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:'.$record->opened_on->toDateString()],
            'pain_score' => ['nullable', 'integer', 'between:0,10'],
            'pain_location' => ['nullable', 'string', 'max:500'],
            'special_tests' => $text,
            'observations' => $text,

            'rom' => ['array', 'max:'.self::MAX_ROWS],
            'rom.*.joint' => ['required', 'string', Rule::in(array_keys(ClinicalCatalog::joints()))],
            'rom.*.movement' => ['required', 'string', 'max:40'],
            'rom.*.side' => ['required', Rule::enum(BodySide::class)],
            'rom.*.mode' => ['required', Rule::enum(RomMode::class)],
            'rom.*.degrees' => ['required', 'integer', 'between:-30,200'],

            'strength' => ['array', 'max:'.self::MAX_ROWS],
            'strength.*.muscle_group' => ['required', 'string', Rule::in(array_keys(ClinicalCatalog::muscleGroups()))],
            'strength.*.side' => ['required', Rule::enum(BodySide::class)],
            'strength.*.grade' => ['required', 'integer', 'between:0,5'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $this->validateInitialIsUnique($validator);
            $this->validateRom($validator);
            $this->validateStrength($validator);
        }];
    }

    private function validateInitialIsUnique(Validator $validator): void
    {
        if ($this->input('type') !== AssessmentType::Inicial->value) {
            return;
        }

        /** @var ClinicalRecord $record */
        $record = $this->route('clinicalRecord');
        /** @var Assessment|null $current */
        $current = $this->route('assessment');

        $exists = $record->assessments()
            ->where('type', AssessmentType::Inicial->value)
            ->when($current, fn ($q) => $q->whereKeyNot($current->id))
            ->exists();

        if ($exists) {
            $validator->errors()->add('type', 'Este episodio ya tiene una evaluación inicial. Registra una reevaluación.');
        }
    }

    private function validateRom(Validator $validator): void
    {
        $seen = [];

        foreach ($this->input('rom', []) as $i => $row) {
            $movement = ClinicalCatalog::movement($row['joint'], $row['movement']);

            if (! $movement) {
                $validator->errors()->add("rom.{$i}.movement", 'Movimiento no válido para esa articulación.');

                continue;
            }

            if (! $this->sideMatches($movement['sided'], $row['side'])) {
                $validator->errors()->add("rom.{$i}.side", $movement['sided'] ? 'Indica el lado (izquierdo o derecho).' : 'Este movimiento no se mide por lado.');
            }

            $key = "{$row['joint']}|{$row['movement']}|{$row['side']}|{$row['mode']}";
            if (isset($seen[$key])) {
                $validator->errors()->add("rom.{$i}.movement", 'Esta medición está repetida.');
            }
            $seen[$key] = true;
        }
    }

    private function validateStrength(Validator $validator): void
    {
        $seen = [];

        foreach ($this->input('strength', []) as $i => $row) {
            $group = ClinicalCatalog::muscleGroup($row['muscle_group']);

            if (! $this->sideMatches($group['sided'], $row['side'])) {
                $validator->errors()->add("strength.{$i}.side", $group['sided'] ? 'Indica el lado (izquierdo o derecho).' : 'Este grupo muscular no se mide por lado.');
            }

            $key = "{$row['muscle_group']}|{$row['side']}";
            if (isset($seen[$key])) {
                $validator->errors()->add("strength.{$i}.muscle_group", 'Esta medición está repetida.');
            }
            $seen[$key] = true;
        }
    }

    private function sideMatches(bool $sided, string $side): bool
    {
        return $sided ? $side !== BodySide::NoAplica->value : $side === BodySide::NoAplica->value;
    }

    public function attributes(): array
    {
        return [
            'type' => 'el tipo de evaluación',
            'assessed_on' => 'la fecha',
            'pain_score' => 'el dolor (EVA)',
            'pain_location' => 'la localización del dolor',
            'special_tests' => 'las pruebas especiales',
            'observations' => 'las observaciones',
            'rom.*.joint' => 'la articulación',
            'rom.*.movement' => 'el movimiento',
            'rom.*.side' => 'el lado',
            'rom.*.mode' => 'activo/pasivo',
            'rom.*.degrees' => 'los grados',
            'strength.*.muscle_group' => 'el grupo muscular',
            'strength.*.side' => 'el lado',
            'strength.*.grade' => 'el grado',
        ];
    }

    public function messages(): array
    {
        return [
            'assessed_on.after_or_equal' => 'La fecha no puede ser anterior al inicio del episodio.',
            'assessed_on.before_or_equal' => 'La fecha no puede ser futura.',
        ];
    }

    /** @return array<string, mixed> */
    public function assessmentData(): array
    {
        return $this->safe()->only(['type', 'assessed_on', 'pain_score', 'pain_location', 'special_tests', 'observations']);
    }

    /** @return list<array{joint: string, movement: string, side: string, mode: string, degrees: int}> */
    public function romRows(): array
    {
        return array_map(fn ($r) => [
            'joint' => $r['joint'], 'movement' => $r['movement'], 'side' => $r['side'], 'mode' => $r['mode'], 'degrees' => (int) $r['degrees'],
        ], $this->validated('rom', []));
    }

    /** @return list<array{muscle_group: string, side: string, grade: int}> */
    public function strengthRows(): array
    {
        return array_map(fn ($r) => [
            'muscle_group' => $r['muscle_group'], 'side' => $r['side'], 'grade' => (int) $r['grade'],
        ], $this->validated('strength', []));
    }
}
