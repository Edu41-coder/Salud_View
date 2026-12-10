<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Un paciente terminó de ser atendido.
 *
 * Vive en el núcleo (no en el módulo Citas) para que otros módulos, como Historia
 * Clínica, puedan escucharlo sin depender del módulo Citas. Solo lleva ids.
 */
class CitaAtendida
{
    use Dispatchable;

    public function __construct(
        public readonly string $citaId,
        public readonly string $pacienteId,
        public readonly string $personalId,
        public readonly string $centroId,
        public readonly ?string $servicioId = null,
    ) {}
}
