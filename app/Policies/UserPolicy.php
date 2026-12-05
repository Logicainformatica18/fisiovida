<?php

namespace App\Policies;

use App\Models\User;

/** La gestión de usuarios es exclusiva del administrador. */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function create(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function update(User $actor, User $user): bool
    {
        return $actor->isAdmin();
    }

    /** Nadie se desactiva a sí mismo ni deja la clínica sin administrador activo. */
    public function toggleActive(User $actor, User $user): bool
    {
        return $actor->isAdmin()
            && ! $actor->is($user)
            && ! $user->isLastActiveAdmin();
    }

    public function resetPassword(User $actor, User $user): bool
    {
        return $actor->isAdmin() && ! $actor->is($user);
    }
}
