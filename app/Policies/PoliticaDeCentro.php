<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Base para los datos que pertenecen a un centro (consultorios, personal, horarios...):
 * solo los gestiona el administrador de ese mismo centro.
 */
abstract class PoliticaDeCentro
{
    public function viewAny(User $user): bool
    {
        return $this->administraUnCentro($user);
    }

    public function create(User $user): bool
    {
        return $this->administraUnCentro($user);
    }

    public function update(User $user, Model $modelo): bool
    {
        return $this->administraUnCentro($user) && $modelo->centro_id === $user->centro_id;
    }

    public function delete(User $user, Model $modelo): bool
    {
        return $this->update($user, $modelo);
    }

    protected function administraUnCentro(User $user): bool
    {
        return $user->centro_id !== null && $user->tieneRol(Rol::AdminCentro);
    }
}
