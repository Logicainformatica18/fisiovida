<?php

namespace Database\Factories;

use App\Enums\AssessmentType;
use App\Models\Assessment;
use App\Models\ClinicalRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/** Evaluaciones FICTICIAS (sin mediciones; ver withMeasurements). @extends Factory<Assessment> */
class AssessmentFactory extends Factory
{
    protected $model = Assessment::class;

    public function definition(): array
    {
        return [
            'clinical_record_id' => ClinicalRecord::factory(),
            'type' => AssessmentType::Inicial,
            'assessed_on' => fn (array $a) => ClinicalRecord::find($a['clinical_record_id'])?->opened_on->toDateString() ?? today()->toDateString(),
            'assessed_by' => fn (array $a) => ClinicalRecord::find($a['clinical_record_id'])?->physiotherapist_id,
            'pain_score' => fake()->numberBetween(4, 9),
            'pain_location' => 'Zona referida por el paciente.',
            'special_tests' => fake()->randomElement(['Lasègue negativo.', 'Neer positivo.', 'Cajón anterior negativo.', null]),
            'observations' => 'Paciente colaborador.',
        ];
    }

    public function reassessment(): static
    {
        return $this->state(['type' => AssessmentType::Reevaluacion, 'pain_score' => fake()->numberBetween(1, 5)]);
    }

    /** Agrega mediciones de rodilla y cuádriceps (para pruebas y demo). */
    public function withMeasurements(int $flexion = 100, int $grade = 3): static
    {
        return $this->afterCreating(function (Assessment $assessment) use ($flexion, $grade) {
            $assessment->romMeasurements()->createMany([
                ['joint' => 'rodilla', 'movement' => 'flexion', 'side' => 'derecho', 'mode' => 'activo', 'degrees' => $flexion],
                ['joint' => 'rodilla', 'movement' => 'extension', 'side' => 'derecho', 'mode' => 'activo', 'degrees' => -5],
            ]);
            $assessment->strengthMeasurements()->createMany([
                ['muscle_group' => 'cuadriceps', 'side' => 'derecho', 'grade' => $grade],
                ['muscle_group' => 'isquiotibiales', 'side' => 'derecho', 'grade' => min(5, $grade + 1)],
            ]);
        });
    }
}
