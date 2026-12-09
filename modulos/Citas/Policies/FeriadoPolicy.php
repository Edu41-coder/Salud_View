<?php

namespace Modulos\Citas\Policies;

use App\Enums\Rol;
use App\Models\User;

/**
 * Los feriados los mantiene el administrador central; los administradores de centro los consultan.
 */
class FeriadoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->tieneRol(Rol::AdminCentral) || ($user->centro_id !== null && $user->tieneRol(Rol::AdminCentro));
    }

    public function create(User $user): bool
    {
        return $user->tieneRol(Rol::AdminCentral);
    }

    public function delete(User $user): bool
    {
        return $user->tieneRol(Rol::AdminCentral);
    }
}
