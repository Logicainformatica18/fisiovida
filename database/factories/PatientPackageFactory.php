<?php

namespace Database\Factories;

use App\Models\Patient;
use App\Models\PatientPackage;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PatientPackage> */
class PatientPackageFactory extends Factory
{
    protected $model = PatientPackage::class;

    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'service_id' => Service::factory(),
            'package_plan_id' => null,
            'name' => 'Paquete 10 sesiones',
            'sessions_total' => 10,
            'list_price_cents' => 70000,
            'discount_cents' => 0,
            'total_cents' => 70000,
            'purchased_on' => today()->subDays(10)->toDateString(),
            'expires_on' => today()->addDays(80)->toDateString(),
        ];
    }

    public function expired(): static
    {
        return $this->state(['purchased_on' => today()->subDays(100)->toDateString(), 'expires_on' => today()->subDays(10)->toDateString()]);
    }
}
