<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\User;

/**
 * El catálogo nacional de servicios lo mantiene solo el administrador central.
 */
class ServicioPolicy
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
