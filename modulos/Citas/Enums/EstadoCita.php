<?php

namespace Modulos\Citas\Enums;

use App\Enums\ConEtiquetas;

enum EstadoCita: string
{
    use ConEtiquetas;

    case Reservada = 'reservada';
    case Confirmada = 'confirmada';
    case Presente = 'presente';
    case Atendida = 'atendida';
    case Ausente = 'ausente';
    case Cancelada = 'cancelada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Reservada => 'Reservada',
            self::Confirmada => 'Confirmada',
            self::Presente => 'Presente',
            self::Atendida => 'Atendida',
            self::Ausente => 'No se presentó',
            self::Cancelada => 'Cancelada',
        };
    }
}
