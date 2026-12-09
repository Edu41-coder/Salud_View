<?php

namespace Modulos\Citas\Enums;

use App\Enums\ConEtiquetas;

/**
 * en_espera → llamado → en_atencion → atendido
 *                └──→ ausente
 * en_espera → cancelado (desde ventanilla)
 */
enum EstadoTurno: string
{
    use ConEtiquetas;

    case EnEspera = 'en_espera';
    case Llamado = 'llamado';
    case EnAtencion = 'en_atencion';
    case Atendido = 'atendido';
    case Ausente = 'ausente';
    case Cancelado = 'cancelado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::EnEspera => 'En espera',
            self::Llamado => 'Llamado',
            self::EnAtencion => 'En atención',
            self::Atendido => 'Atendido',
            self::Ausente => 'No se presentó',
            self::Cancelado => 'Cancelado',
        };
    }

    /**
     * @return list<self> Estados de un turno que sigue en la cola.
     */
    public static function activos(): array
    {
        return [self::EnEspera, self::Llamado, self::EnAtencion];
    }
}
