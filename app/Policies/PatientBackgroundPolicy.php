<?php

namespace App\Policies;

use App\Models\PatientBackground;
use App\Models\User;

/** Antecedentes: cualquier profesional clínico los edita; el historial lo ven el admin y quien los registró. */
class PatientBackgroundPolicy
{
    public function update(User $user, PatientBackground $background): bool
    {
        return $user->canSeeClinicalData();
    }

    public function viewRevisions(User $user, PatientBackground $background): bool
    {
        return $user->canSeeClinicalData() && ($user->isAdmin() || $background->created_by === $user->id);
    }
}
