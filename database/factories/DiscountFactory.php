<?php

namespace Database\Factories;

use App\Enums\DiscountType;
use App\Models\Discount;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Discount> */
class DiscountFactory extends Factory
{
    protected $model = Discount::class;

    public function definition(): array
    {
        return [
            'name' => 'Adulto mayor',
            'type' => DiscountType::Porcentaje,
            'value' => 10,
            'valid_from' => today()->subMonth()->toDateString(),
            'valid_until' => null,
            'is_active' => true,
        ];
    }

    public function fixed(int $cents): static
    {
        return $this->state(['type' => DiscountType::Monto, 'value' => $cents, 'name' => 'Convenio']);
    }
}
