<?php

namespace App\Support;

use App\Enums\Rol;
use App\Models\Personal;
use App\Models\User;

/**
 * Ficha de personal de la cuenta, si es personal de salud del centro: con uno de los roles
 * pedidos (por defecto médico o enfermería) y su ficha de personal activa en ese centro.
 * La usan los módulos clínicos para decidir quién atiende.
 */
final class PersonalDeSalud
{
    public static function de(User $user, Rol ...$roles): ?Personal
    {
        $roles = $roles ?: [Rol::Medico, Rol::Enfermeria];

        if ($user->centro_id === null || ! $user->tieneRol(...$roles)) {
            return null;
        }

        $personal = $user->personal;

        return $personal && $personal->activo && $personal->centro_id === $user->centro_id ? $personal : null;
    }
}
