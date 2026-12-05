<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Patient;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pagos FICTICIOS sin asignaciones (para listas y caja). Para pagos con
 * asignaciones usar PaymentService::register.
 *
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'number' => fn () => (int) Payment::max('number') + 1,
            'paid_on' => today()->toDateString(),
            'method' => PaymentMethod::Efectivo,
            'amount_cents' => 8000,
        ];
    }
}
