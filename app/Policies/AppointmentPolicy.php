<?php

namespace App\Policies;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;

/** Agenda: los tres roles la gestionan. Una cita cancelada o atendida no se reprograma. */
class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return ! in_array($appointment->status, [AppointmentStatus::Cancelada, AppointmentStatus::Atendida], true);
    }

    public function changeStatus(User $user, Appointment $appointment): bool
    {
        return $appointment->status !== AppointmentStatus::Cancelada;
    }

    public function cancel(User $user, Appointment $appointment): bool
    {
        return $appointment->status !== AppointmentStatus::Cancelada;
    }
}
