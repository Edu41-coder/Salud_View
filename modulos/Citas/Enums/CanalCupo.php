<?php

namespace Modulos\Citas\Enums;

use App\Enums\ConEtiquetas;

/**
 * Canal por el que se puede asignar un cupo. Define también quién lo controla.
 */
enum CanalCupo: string
{
    use ConEtiquetas;

    case Online = 'online';
    case Presencial = 'presencial';
    case Prioridad = 'prioridad';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Online => 'En línea',
            self::Presencial => 'Presencial',
            self::Prioridad => 'Prioridad',
        };
    }

    /**
     * El central asigna los cupos en línea; el centro, los presenciales y de prioridad.
     */
    public function loControlaElCentral(): bool
    {
        return $this === self::Online;
    }
}
