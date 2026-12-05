<?php

namespace Database\Factories;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** Citas FICTICIAS (por defecto mañana a las 10:00, 60 min). @extends Factory<Appointment> */
class AppointmentFactory extends Factory
{
    protected $model = Appointment::class;

    public function definition(): array
    {
        $start = today()->addDay()->setTime(10, 0);

        return [
            'patient_id' => Patient::factory(),
            'professional_id' => User::factory()->fisioterapeuta(),
            'service_id' => Service::factory(),
            'starts_at' => $start,
            'ends_at' => $start->addHour(),
            'status' => AppointmentStatus::Programada,
            'price_cents' => 8000,
        ];
    }

    public function at(string $datetime, int $minutes = 60): static
    {
        return $this->state(fn () => ['starts_at' => now()->parse($datetime), 'ends_at' => now()->parse($datetime)->addMinutes($minutes)]);
    }
}
