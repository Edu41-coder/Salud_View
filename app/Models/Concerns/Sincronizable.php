<?php

namespace App\Models\Concerns;

use App\Support\Salud;
use App\Sync\BandejaSync;
use Illuminate\Database\Eloquent\Model;

/**
 * Registros que se sincronizan entre el servidor central y los centros.
 * Requiere las columnas `origen` y `sincronizado_en` ($table->sincronizable()).
 *
 * - origen: quién creó el registro (código del centro o "central"). Es su dueño:
 *   en un conflicto gana su versión.
 * - sincronizado_en: el updated_at de la última versión acordada con el otro lado.
 *   Hay cambios sin sincronizar si es nulo o menor que updated_at.
 * Cada cambio en un centro se anota en sync_outbox (si la tabla se sincroniza hacia el central).
 */
trait Sincronizable
{
    public static function bootSincronizable(): void
    {
        static::creating(function (Model $modelo) {
            $modelo->origen ??= Salud::identidad();
        });

        static::saved(fn (Model $modelo) => app(BandejaSync::class)->anotar($modelo, BandejaSync::GUARDAR));

        static::deleted(function (Model $modelo) {
            // El borrado lógico (deleted_at) viaja como un cambio más.
            $logico = method_exists($modelo, 'isForceDeleting') && ! $modelo->isForceDeleting();
            app(BandejaSync::class)->anotar($modelo, $logico ? BandejaSync::GUARDAR : BandejaSync::ELIMINAR);
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(fn (Model $modelo) => app(BandejaSync::class)->anotar($modelo, BandejaSync::GUARDAR));
        }
    }

    public function initializeSincronizable(): void
    {
        $this->mergeCasts(['sincronizado_en' => 'datetime']);
    }

    public function tieneCambiosSinSincronizar(): bool
    {
        return $this->sincronizado_en === null || $this->updated_at?->gt($this->sincronizado_en);
    }
}
