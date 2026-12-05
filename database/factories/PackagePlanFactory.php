<?php

namespace Database\Factories;

use App\Models\PackagePlan;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PackagePlan> */
class PackagePlanFactory extends Factory
{
    protected $model = PackagePlan::class;

    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'name' => 'Paquete 10 sesiones',
            'sessions' => 10,
            'price_cents' => 70000,
            'validity_days' => 90,
            'is_active' => true,
        ];
    }
}
