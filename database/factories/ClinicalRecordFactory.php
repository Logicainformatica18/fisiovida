<?php

namespace Database\Factories;

use App\Enums\ClinicalRecordStatus;
use App\Models\ClinicalRecord;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** Episodios clínicos FICTICIOS. Por defecto, abierto. @extends Factory<ClinicalRecord> */
class ClinicalRecordFactory extends Factory
{
    protected $model = ClinicalRecord::class;

    private const CASES = [
        ['Dolor lumbar de 3 semanas al estar sentado.', 'Lumbalgia mecánica', 'Disfunción lumbar con limitación de flexión y debilidad de core.'],
        ['Dolor en rodilla derecha al subir escaleras.', 'Condromalacia rotuliana', 'Síndrome femoropatelar con debilidad de cuádriceps.'],
        ['Dolor de hombro izquierdo al elevar el brazo.', 'Tendinopatía del supraespinoso', 'Pinzamiento subacromial con limitación de abducción.'],
        ['Esguince de tobillo derecho hace 10 días.', 'Esguince de tobillo grado II', 'Inestabilidad lateral de tobillo con edema residual.'],
        ['Dolor cervical y cefalea al trabajar en computadora.', 'Cervicalgia', 'Cervicalgia postural con contractura de trapecio.'],
    ];

    public function definition(): array
    {
        [$complaint, $medical, $physio] = fake()->randomElement(self::CASES);

        return [
            'patient_id' => Patient::factory(),
            'physiotherapist_id' => User::factory()->fisioterapeuta(),
            'opened_on' => fake()->dateTimeBetween('-4 months', '-2 weeks')->format('Y-m-d'),
            'chief_complaint' => $complaint,
            'medical_diagnosis' => $medical,
            'referring_doctor' => fake()->boolean(50) ? 'Dr. '.fake('es_PE')->lastName() : null,
            'physio_diagnosis' => $physio,
            'treatment_goals' => 'Disminuir el dolor a EVA ≤ 2, recuperar el rango articular completo y volver a sus actividades.',
            'treatment_plan' => '10 sesiones: agentes físicos, terapia manual, ejercicio terapéutico progresivo.',
        ];
    }

    public function discharged(): static
    {
        return $this->state([
            'status' => ClinicalRecordStatus::Alta,
            'closed_on' => today()->subDays(3)->toDateString(),
            'discharge_notes' => 'Objetivos cumplidos. Indicaciones de ejercicios en casa.',
        ]);
    }

    public function abandoned(): static
    {
        return $this->state([
            'status' => ClinicalRecordStatus::Abandono,
            'closed_on' => today()->subDays(10)->toDateString(),
        ]);
    }
}
