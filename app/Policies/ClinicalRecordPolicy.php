<?php

namespace App\Policies;

use App\Models\ClinicalRecord;
use App\Models\Patient;
use App\Models\User;

/**
 * Historia clínica. Recepción no ve nada clínico.
 * Fisioterapeuta: ve todo, edita solo sus episodios abiertos. Admin: todo.
 */
class ClinicalRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canSeeClinicalData();
    }

    public function view(User $user, ClinicalRecord $record): bool
    {
        return $user->canSeeClinicalData();
    }

    public function create(User $user, Patient $patient): bool
    {
        return $user->canSeeClinicalData() && ! $patient->trashed();
    }

    public function update(User $user, ClinicalRecord $record): bool
    {
        return $user->canSeeClinicalData()
            && $record->isOpen()
            && ($user->isAdmin() || $record->belongsToUser($user));
    }

    /** Dar de alta o marcar abandono. */
    public function close(User $user, ClinicalRecord $record): bool
    {
        return $this->update($user, $record);
    }

    public function reopen(User $user, ClinicalRecord $record): bool
    {
        return $user->isAdmin() && ! $record->isOpen();
    }

    public function delete(User $user, ClinicalRecord $record): bool
    {
        return $user->isAdmin();
    }

    /** Agregar evaluaciones (cualquier profesional clínico, si el episodio está abierto). */
    public function addEntries(User $user, ClinicalRecord $record): bool
    {
        return $user->canSeeClinicalData() && $record->isOpen() && ! $record->patient->trashed();
    }

    public function viewRevisions(User $user, ClinicalRecord $record): bool
    {
        return $user->canSeeClinicalData() && ($user->isAdmin() || $record->belongsToUser($user));
    }

    public function forceDelete(User $user, ClinicalRecord $record): bool
    {
        return false;
    }
}
