<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Un profesional cerró una consulta con receta.
 *
 * Lo emite Historia Clínica y lo escucha Farmacia (recetas por entregar). Vive en el núcleo
 * para que ninguno de los dos módulos dependa del otro: por eso lleva también los
 * medicamentos recetados, así Farmacia no lee las tablas de la historia clínica. Nunca se
 * registra en los logs (las indicaciones son datos de salud).
 */
class RecetaEmitida
{
    use Dispatchable;

    /**
     * @param  list<array{id: string, medicamento: string, codigo_liname: ?string, cantidad: ?int, indicaciones: ?string}>  $items
     */
    public function __construct(
        public readonly string $recetaId,
        public readonly string $consultaId,
        public readonly string $pacienteId,
        public readonly string $personalId,
        public readonly string $centroId,
        public readonly array $items = [],
    ) {}
}
