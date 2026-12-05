<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Service> */
class ServiceFactory extends Factory
{
    protected $model = Service::class;

    public function definition(): array
    {
        return [
            'name' => 'Sesión de fisioterapia',
            'description' => null,
            'duration_minutes' => 60,
            'price_cents' => 8000,
            'color' => '#0ea5e9',
            'is_active' => true,
        ];
    }
}
