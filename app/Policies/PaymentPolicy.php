<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\Payment;
use App\Models\User;

/** Pagos: todos los roles registran y consultan; solo el admin anula y ve ingresos por rango. */
class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Payment $payment): bool
    {
        return true;
    }

    public function create(User $user, Patient $patient): bool
    {
        return true;
    }

    public function void(User $user, Payment $payment): bool
    {
        return $user->isAdmin() && ! $payment->isVoided();
    }

    /** Totales por rango de fechas (ingresos del periodo). */
    public function viewIncome(User $user): bool
    {
        return $user->isAdmin();
    }
}
