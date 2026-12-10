<?php

namespace Modulos\HistoriaClinica\Policies;

use App\Enums\Rol;
use App\Models\Personal;
use App\Models\User;
use Modulos\HistoriaClinica\Models\Consulta;

/**
 * La historia clínica solo la ven los profesionales de salud del centro (rol médico con su
 * ficha de personal activa). Ni la ventanilla ni el administrador la leen: la Norma Técnica
 * del Expediente Clínico la reserva al personal que atiende.
 *
 * - Una consulta cerrada la ve cualquier profesional del centro.
 * - Un borrador solo lo ve y lo edita su autor.
 * - Las aclaraciones las agrega el autor de la consulta.
 *
 * Enfermería (Etapa 12) entra a la historia para la preconsulta, el control prenatal y el
 * de crecimiento, pero no lee las consultas médicas.
 */
class ConsultaPolicy
{
    /**
     * Profesional del centro vinculado a la cuenta, o null si no puede usar la historia.
     */
    public static function profesional(User $user): ?Personal
    {
        if ($user->centro_id === null || ! $user->tieneRol(Rol::Medico)) {
            return null;
        }

        $personal = $user->personal;

        return $personal && $personal->activo && $personal->centro_id === $user->centro_id ? $personal : null;
    }

    /**
     * Personal de salud del centro que usa la historia: médico o enfermería, con su ficha
     * de personal activa en ese centro.
     */
    public static function personalDeSalud(User $user): ?Personal
    {
        if ($user->centro_id === null || ! $user->tieneRol(Rol::Medico, Rol::Enfermeria)) {
            return null;
        }

        $personal = $user->personal;

        return $personal && $personal->activo && $personal->centro_id === $user->centro_id ? $personal : null;
    }

    public function acceder(User $user): bool
    {
        return self::profesional($user) !== null;
    }

    public function view(User $user, Consulta $consulta): bool
    {
        $profesional = self::profesional($user);

        return $profesional !== null
            && $consulta->centro_id === $user->centro_id
            && ($consulta->estaCerrada() || $consulta->personal_id === $profesional->id);
    }

    public function update(User $user, Consulta $consulta): bool
    {
        return ! $consulta->estaCerrada() && $this->esAutor($user, $consulta);
    }

    public function delete(User $user, Consulta $consulta): bool
    {
        return $this->update($user, $consulta);
    }

    public function aclarar(User $user, Consulta $consulta): bool
    {
        return $consulta->estaCerrada() && $this->esAutor($user, $consulta);
    }

    private function esAutor(User $user, Consulta $consulta): bool
    {
        $profesional = self::profesional($user);

        return $profesional !== null
            && $consulta->centro_id === $user->centro_id
            && $consulta->personal_id === $profesional->id;
    }
}
