<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\Paciente;
use App\Models\User;

/**
 * Los pacientes son compartidos entre centros: cualquier personal de atención los busca
 * (también farmacia, para entregar recetas en papel). Los registra admisión.
 */
class PacientePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->centro_id !== null && $user->tieneRol(Rol::AdminCentro, Rol::Admision, Rol::Medico, Rol::Enfermeria, Rol::Farmacia);
    }

    public function view(User $user, Paciente $paciente): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->centro_id !== null && $user->tieneRol(Rol::AdminCentro, Rol::Admision);
    }

    public function update(User $user, Paciente $paciente): bool
    {
        return $this->create($user);
    }
}
