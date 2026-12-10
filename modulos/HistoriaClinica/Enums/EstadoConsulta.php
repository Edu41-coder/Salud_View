<?php

namespace Modulos\HistoriaClinica\Enums;

use App\Enums\ConEtiquetas;

/**
 * borrador: el profesional todavía la escribe (solo la ve él).
 * cerrada: firmada; ya no se modifica, solo se le agregan aclaraciones.
 */
enum EstadoConsulta: string
{
    use ConEtiquetas;

    case Borrador = 'borrador';
    case Cerrada = 'cerrada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Borrador => 'Sin cerrar',
            self::Cerrada => 'Cerrada',
        };
    }
}
