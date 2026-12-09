<?php

namespace Modulos\Citas\Policies;

use App\Enums\Rol;
use App\Models\User;

/**
 * La agenda la consultan admisión, los médicos y el administrador de su centro.
 * Solo el administrador puede generarla a mano.
 */
class CupoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->centro_id !== null && $user->tieneRol(Rol::AdminCentro, Rol::Admision, Rol::Medico);
    }

    public function generar(User $user): bool
    {
        return $user->centro_id !== null && $user->tieneRol(Rol::AdminCentro);
    }
}
