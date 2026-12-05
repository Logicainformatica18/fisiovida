<?php

namespace Database\Factories;

use App\Enums\DocumentType;
use App\Enums\GuardianRelationship;
use App\Enums\ReferralSource;
use App\Enums\Sex;
use App\Models\ConsentTemplate;
use App\Models\Patient;
use App\Models\PatientConsent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pacientes FICTICIOS (faker es_PE). Por defecto, adulto sin consentimiento.
 *
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    protected $model = Patient::class;

    public function definition(): array
    {
        $faker = fake('es_PE');
        $sex = $faker->randomElement([Sex::Femenino, Sex::Masculino]);

        return [
            'first_name' => $faker->firstName($sex === Sex::Femenino ? 'female' : 'male'),
            'last_name' => $faker->lastName().' '.$faker->lastName(),
            'document_type' => DocumentType::Dni,
            'document_number' => (string) $faker->unique()->numberBetween(10000000, 79999999),
            'birth_date' => $faker->dateTimeBetween('-75 years', '-19 years')->format('Y-m-d'),
            'sex' => $sex,
            'phone' => '9'.$faker->numerify('########'),
            'email' => $faker->boolean(60) ? $faker->unique()->safeEmail() : null,
            'address' => $faker->boolean(70) ? $faker->streetAddress() : null,
            'district' => $faker->randomElement(['Miraflores', 'San Isidro', 'Surco', 'San Borja', 'Lince', 'Jesús María', 'La Molina', 'Pueblo Libre']),
            'occupation' => $faker->randomElement(['Docente', 'Contador', 'Estudiante', 'Ingeniera', 'Comerciante', 'Jubilado', 'Enfermera', null]),
            'emergency_contact_name' => $faker->name(),
            'emergency_contact_phone' => '9'.$faker->numerify('########'),
            'emergency_contact_relationship' => $faker->randomElement(['Esposo(a)', 'Hijo(a)', 'Hermano(a)', 'Madre']),
            'referral_source' => $faker->randomElement(ReferralSource::cases()),
            'notes' => null,
        ];
    }

    /** Menor de edad con apoderado. */
    public function minor(): static
    {
        return $this->state(function () {
            $faker = fake('es_PE');

            return [
                'birth_date' => $faker->dateTimeBetween('-17 years', '-4 years')->format('Y-m-d'),
                'phone' => null,
                'occupation' => 'Estudiante',
                'guardian_name' => $faker->name('female'),
                'guardian_document_type' => DocumentType::Dni,
                'guardian_document_number' => (string) $faker->unique()->numberBetween(10000000, 79999999),
                'guardian_relationship' => GuardianRelationship::Madre,
                'guardian_phone' => '9'.$faker->numerify('########'),
            ];
        });
    }

    /** Con consentimiento vigente (firmado por el paciente o, si es menor, por el apoderado). */
    public function withConsent(bool $media = true): static
    {
        return $this->afterCreating(function (Patient $patient) use ($media) {
            $minor = $patient->isMinor();

            $consent = new PatientConsent([
                'consent_template_id' => ConsentTemplate::current()->id,
                'accepted_at' => now()->subDays(fake()->numberBetween(0, 200)),
                'signed_by' => $minor ? 'apoderado' : 'paciente',
                'signer_name' => $minor ? $patient->guardian_name : $patient->full_name,
                'signer_document_type' => $minor ? $patient->guardian_document_type : $patient->document_type,
                'signer_document_number' => $minor ? $patient->guardian_document_number : $patient->document_number,
                'signer_relationship' => $minor ? $patient->guardian_relationship : null,
                'accepts_data_processing' => true,
                'accepts_media' => $media,
                'accepts_reminders' => true,
            ]);
            $consent->patient()->associate($patient)->save();
        });
    }
}
