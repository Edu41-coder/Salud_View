<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Un profesional cerró una consulta con receta.
 *
 * Lo emite Historia Clínica y lo escuchará la futura Farmacia (dispensación). Vive en el
 * núcleo para que ninguno de los dos módulos dependa del otro. Solo lleva ids.
 */
class RecetaEmitida
{
    use Dispatchable;

    public function __construct(
        public readonly string $recetaId,
        public readonly string $consultaId,
        public readonly string $pacienteId,
        public readonly string $personalId,
        public readonly string $centroId,
    ) {}
}
