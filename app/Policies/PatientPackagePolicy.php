<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\PatientPackage;
use App\Models\User;

/** Paquetes del paciente: vender y registrar sesiones, todos; revertir, ampliar y anular, solo el admin. */
class PatientPackagePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user, Patient $patient): bool
    {
        return ! $patient->trashed();
    }

    public function registerUsage(User $user, PatientPackage $package): bool
    {
        return $package->isUsable() && ! $package->patient->trashed();
    }

    public function revertUsage(User $user, PatientPackage $package): bool
    {
        return $user->isAdmin() && $package->cancelled_at === null;
    }

    public function extend(User $user, PatientPackage $package): bool
    {
        return $user->isAdmin() && $package->cancelled_at === null && $package->remainingSessions() > 0;
    }

    public function cancel(User $user, PatientPackage $package): bool
    {
        return $user->isAdmin() && $package->cancelled_at === null;
    }
}
