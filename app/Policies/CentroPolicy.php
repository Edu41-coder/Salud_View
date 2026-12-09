<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\User;

/**
 * Los centros los da de alta y edita solo el administrador central.
 */
class CentroPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->tieneRol(Rol::AdminCentral);
    }

    public function create(User $user): bool
    {
        return $user->tieneRol(Rol::AdminCentral);
    }

    public function update(User $user): bool
    {
        return $user->tieneRol(Rol::AdminCentral);
    }
}
