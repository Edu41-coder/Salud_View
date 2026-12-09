<?php

namespace App\Models\Concerns;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Para modelos que se autentican solo con un token de Sanctum (los centros ante el
 * central): no tienen contraseña ni sesión.
 *
 * @see Authenticatable
 */
trait AutenticablePorToken
{
    public function getAuthIdentifierName(): string
    {
        return $this->getKeyName();
    }

    public function getAuthIdentifier(): mixed
    {
        return $this->getKey();
    }

    public function getAuthPasswordName(): string
    {
        return 'password';
    }

    public function getAuthPassword(): string
    {
        return '';
    }

    public function getRememberToken(): ?string
    {
        return null;
    }

    public function setRememberToken($value): void {}

    public function getRememberTokenName(): string
    {
        return '';
    }
}
