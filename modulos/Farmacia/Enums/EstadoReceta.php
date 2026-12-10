<?php

namespace Modulos\Farmacia\Enums;

use App\Enums\ConEtiquetas;

/**
 *   pendiente → parcial → completa
 *        └─────────┴──→ cerrada (terminada sin entregar todo)
 */
enum EstadoReceta: string
{
    use ConEtiquetas;

    case Pendiente = 'pendiente';
    case Parcial = 'parcial';
    case Completa = 'completa';
    case Cerrada = 'cerrada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Por entregar',
            self::Parcial => 'Entrega parcial',
            self::Completa => 'Entregada',
            self::Cerrada => 'Cerrada sin completar',
        };
    }

    public function abierta(): bool
    {
        return $this === self::Pendiente || $this === self::Parcial;
    }
}
