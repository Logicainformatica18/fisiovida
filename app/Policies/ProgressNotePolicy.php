<?php

namespace App\Policies;

use App\Models\ProgressNote;
use App\Models\User;

/** Notas SOAP: edita el autor o el admin (episodio abierto); elimina el admin. */
class ProgressNotePolicy
{
    public function update(User $user, ProgressNote $note): bool
    {
        return $user->canSeeClinicalData()
            && $note->clinicalRecord->isOpen()
            && ($user->isAdmin() || $note->belongsToUser($user));
    }

    public function delete(User $user, ProgressNote $note): bool
    {
        return $user->isAdmin();
    }

    public function viewRevisions(User $user, ProgressNote $note): bool
    {
        return $user->canSeeClinicalData() && ($user->isAdmin() || $note->belongsToUser($user));
    }

    public function forceDelete(User $user, ProgressNote $note): bool
    {
        return false;
    }
}
