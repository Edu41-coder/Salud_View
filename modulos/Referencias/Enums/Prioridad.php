<?php

namespace Modulos\Referencias\Enums;

use App\Enums\ConEtiquetas;

enum Prioridad: string
{
    use ConEtiquetas;

    case Emergencia = 'emergencia';
    case Urgente = 'urgente';
    case Programada = 'programada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Emergencia => 'Emergencia',
            self::Urgente => 'Urgente',
            self::Programada => 'Programada (consulta)',
        };
    }
}
