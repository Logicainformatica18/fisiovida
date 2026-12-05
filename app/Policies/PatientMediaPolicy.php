<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\PatientMedia;
use App\Models\User;

/**
 * Fotos y videos: solo Admin y Fisioterapeuta. Subir requiere consentimiento
 * vigente que autorice imágenes. Editar: quien subió y el admin. Eliminar: admin.
 */
class PatientMediaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canSeeClinicalData();
    }

    public function view(User $user, PatientMedia $media): bool
    {
        return $user->canSeeClinicalData();
    }

    public function create(User $user, Patient $patient): bool
    {
        return $user->canSeeClinicalData() && ! $patient->trashed() && $patient->hasMediaConsent();
    }

    public function update(User $user, PatientMedia $media): bool
    {
        return $user->canSeeClinicalData() && ($user->isAdmin() || $media->created_by === $user->id);
    }

    public function delete(User $user, PatientMedia $media): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, PatientMedia $media): bool
    {
        return false;
    }
}
