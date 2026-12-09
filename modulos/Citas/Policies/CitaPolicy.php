<?php

namespace Modulos\Citas\Policies;

use App\Enums\Rol;
use App\Models\User;
use Modulos\Citas\Models\Cita;

/**
 * Reservas con QR y validación en ventanilla: admisión y administrador del centro.
 */
class CitaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->centro_id !== null && $user->tieneRol(Rol::Admision, Rol::AdminCentro);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function validarQr(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function view(User $user, Cita $cita): bool
    {
        return $this->viewAny($user) && $cita->centro_id === $user->centro_id;
    }

    public function cancelar(User $user, Cita $cita): bool
    {
        return $this->view($user, $cita);
    }
}
