<?php

namespace App\Policies;

use App\Models\Assessment;
use App\Models\User;

/** Evaluaciones: el fisioterapeuta edita las suyas (si el episodio está abierto); el admin, todas. */
class AssessmentPolicy
{
    public function view(User $user, Assessment $assessment): bool
    {
        return $user->canSeeClinicalData();
    }

    public function update(User $user, Assessment $assessment): bool
    {
        return $user->canSeeClinicalData()
            && $assessment->clinicalRecord->isOpen()
            && ($user->isAdmin() || $assessment->belongsToUser($user));
    }

    public function delete(User $user, Assessment $assessment): bool
    {
        return $user->isAdmin();
    }

    public function viewRevisions(User $user, Assessment $assessment): bool
    {
        return $user->canSeeClinicalData() && ($user->isAdmin() || $assessment->belongsToUser($user));
    }

    public function forceDelete(User $user, Assessment $assessment): bool
    {
        return false;
    }
}
