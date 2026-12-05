<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;

/**
 * Datos personales y consentimiento: los tres roles.
 * Eliminar, restaurar y ver eliminados: solo el administrador.
 * (Los datos clínicos tendrán sus propias Policies desde el Módulo 3.)
 */
class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Patient $patient): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Patient $patient): bool
    {
        return ! $patient->trashed();
    }

    /** Registrar, adjuntar documento o revocar consentimientos. */
    public function manageConsents(User $user, Patient $patient): bool
    {
        return ! $patient->trashed();
    }

    public function delete(User $user, Patient $patient): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, Patient $patient): bool
    {
        return $user->isAdmin();
    }

    public function viewTrashed(User $user): bool
    {
        return $user->isAdmin();
    }

    /** Los registros de salud no se borran definitivamente desde la app. */
    public function forceDelete(User $user, Patient $patient): bool
    {
        return false;
    }
}
