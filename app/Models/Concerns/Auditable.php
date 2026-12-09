<?php

namespace App\Models\Concerns;

use App\Models\Auditoria;
use Illuminate\Database\Eloquent\Model;

/**
 * Anota en la bitácora de auditoría quién crea, edita o elimina el registro.
 * En las ediciones guarda solo los nombres de los campos cambiados, nunca sus valores.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn (Model $modelo) => Auditoria::registrar('crear', $modelo));

        static::updated(function (Model $modelo) {
            $campos = array_values(array_diff(
                array_keys($modelo->getChanges()),
                ['updated_at', 'sincronizado_en', 'remember_token'],
            ));

            if ($campos !== []) {
                Auditoria::registrar('editar', $modelo, $campos);
            }
        });

        static::deleted(fn (Model $modelo) => Auditoria::registrar('eliminar', $modelo));
    }
}
