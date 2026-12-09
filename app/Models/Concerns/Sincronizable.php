<?php

namespace App\Models\Concerns;

use App\Support\Salud;
use Illuminate\Database\Eloquent\Model;

/**
 * Registros que se sincronizan entre el servidor central y los centros (Etapa 5).
 * Requiere las columnas `origen` y `sincronizado_en` ($table->sincronizable()).
 */
trait Sincronizable
{
    public static function bootSincronizable(): void
    {
        static::creating(function (Model $modelo) {
            $modelo->origen ??= Salud::centro() ?? Salud::MODO_CENTRAL;
        });

        // Todo cambio local deja el registro pendiente de sincronizar.
        static::updating(function (Model $modelo) {
            if (! $modelo->isDirty('sincronizado_en')) {
                $modelo->sincronizado_en = null;
            }
        });
    }

    public function initializeSincronizable(): void
    {
        $this->mergeCasts(['sincronizado_en' => 'datetime']);
    }
}
