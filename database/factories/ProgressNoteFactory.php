<?php

namespace Database\Factories;

use App\Models\ClinicalRecord;
use App\Models\ProgressNote;
use Illuminate\Database\Eloquent\Factories\Factory;

/** Notas SOAP FICTICIAS. @extends Factory<ProgressNote> */
class ProgressNoteFactory extends Factory
{
    protected $model = ProgressNote::class;

    public function definition(): array
    {
        return [
            'clinical_record_id' => ClinicalRecord::factory(),
            'patient_id' => fn (array $a) => ClinicalRecord::find($a['clinical_record_id'])->patient_id,
            'author_id' => fn (array $a) => ClinicalRecord::find($a['clinical_record_id'])->physiotherapist_id,
            'noted_on' => today()->toDateString(),
            'pain_score' => fake()->numberBetween(2, 7),
            'subjective' => 'Refiere menos dolor al caminar.',
            'objective' => 'Mejor control motor; leve edema.',
            'assessment' => 'Evolución favorable.',
            'plan' => 'Progresar ejercicios de fortalecimiento.',
        ];
    }
}
