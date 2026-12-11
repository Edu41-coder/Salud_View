<?php

namespace Modulos\Citas\Policies;

use App\Enums\Rol;
use App\Models\User;
use Modulos\Citas\Models\Turno;

/**
 * Ventanilla: admisión y administrador. Consultorio: médicos (solo su propia cola) y
 * administrador (cualquier profesional de su centro). Pantalla: también la cuenta "pantalla".
 * Cola de enfermería: el rol enfermería, para tomar la preconsulta en orden de llegada.
 */
class TurnoPolicy
{
    public function ventanilla(User $user): bool
    {
        return $this->delCentro($user, Rol::Admision, Rol::AdminCentro);
    }

    public function consultorio(User $user): bool
    {
        return $this->delCentro($user, Rol::Medico, Rol::AdminCentro);
    }

    /** Cola del día para la preconsulta (Etapa 18): enfermería del centro. */
    public function enfermeria(User $user): bool
    {
        return $this->delCentro($user, Rol::Enfermeria);
    }

    public function pantalla(User $user): bool
    {
        return $this->delCentro($user, Rol::Pantalla, Rol::Admision, Rol::AdminCentro);
    }

    /**
     * Llamar, atender, finalizar o marcar ausente un turno.
     */
    public function atender(User $user, Turno $turno): bool
    {
        if (! $this->consultorio($user) || $turno->centro_id !== $user->centro_id) {
            return false;
        }

        return $user->tieneRol(Rol::AdminCentro) || $user->personal?->id === $turno->personal_id;
    }

    public function cancelar(User $user, Turno $turno): bool
    {
        return $this->ventanilla($user) && $turno->centro_id === $user->centro_id;
    }

    public function verTicket(User $user, Turno $turno): bool
    {
        return $this->cancelar($user, $turno);
    }

    private function delCentro(User $user, Rol ...$roles): bool
    {
        return $user->centro_id !== null && $user->tieneRol(...$roles);
    }
}
