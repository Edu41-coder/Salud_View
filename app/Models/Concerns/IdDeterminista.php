<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;

/**
 * Registros de catálogo que el central y los centros crean por separado (sin conexión)
 * y que deben tener el mismo id en todos lados: UUID v5 a partir de una clave natural
 * (p. ej. el código del servicio). Reemplaza a HasUuids en el modelo.
 */
trait IdDeterminista
{
    use HasUuids;

    /**
     * Clave natural que identifica el registro, o null para un UUID v7 aleatorio.
     */
    abstract protected function claveDeterminista(): ?string;

    public function newUniqueId(): string
    {
        $clave = $this->claveDeterminista();

        return $clave === null
            ? (string) Str::uuid7()
            : Uuid::uuid5(Uuid::NAMESPACE_URL, 'salud-view:'.$clave)->toString();
    }
}
