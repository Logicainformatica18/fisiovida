<?php

namespace Database\Factories;

use App\Models\Patient;
use App\Models\PatientBackground;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PatientBackground> */
class PatientBackgroundFactory extends Factory
{
    protected $model = PatientBackground::class;

    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'personal_history' => fake()->randomElement(['Hipertensión arterial controlada.', 'Diabetes tipo 2.', 'Sin antecedentes de importancia.', 'Asma leve.']),
            'family_history' => fake()->randomElement(['Madre con artrosis de rodilla.', 'Padre con diabetes.', null]),
            'surgical_history' => fake()->randomElement(['Apendicectomía (2015).', 'Artroscopia de rodilla derecha (2020).', null]),
            'allergies' => fake()->randomElement(['Niega alergias.', 'Alergia a la penicilina.', null]),
            'current_medication' => fake()->randomElement(['Ninguna.', 'Losartán 50 mg/día.', 'Ibuprofeno a demanda.', null]),
        ];
    }
}
