<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\User;

/**
 * El administrador central gestiona todas las cuentas;
 * el administrador de un centro, solo las de su centro.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->tieneRol(Rol::AdminCentral) || ($user->centro_id !== null && $user->tieneRol(Rol::AdminCentro));
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, User $cuenta): bool
    {
        if ($user->tieneRol(Rol::AdminCentral)) {
            return true;
        }

        return $this->viewAny($user)
            && $cuenta->centro_id === $user->centro_id
            && ! $cuenta->tieneRol(Rol::AdminCentral);
    }
}
