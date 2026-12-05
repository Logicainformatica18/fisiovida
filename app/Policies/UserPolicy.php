<?php

namespace App\Policies;

use App\Models\User;

/**
 * La gestión de usuarios es exclusiva del administrador. Las reglas de negocio
 * (no desactivarse a sí mismo, no dejar la clínica sin administrador) se validan
 * en el controlador para poder mostrar un mensaje claro.
 */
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
}
