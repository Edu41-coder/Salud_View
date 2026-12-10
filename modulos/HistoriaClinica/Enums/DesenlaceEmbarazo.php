<?php

namespace Modulos\HistoriaClinica\Enums;

use App\Enums\ConEtiquetas;

/** Cómo terminó un embarazo (o por qué se cerró su control en este centro). */
enum DesenlaceEmbarazo: string
{
    use ConEtiquetas;

    case Parto = 'parto';
    case Cesarea = 'cesarea';
    case Aborto = 'aborto';
    case Referida = 'referida';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Parto => 'Parto vaginal',
            self::Cesarea => 'Cesárea',
            self::Aborto => 'Aborto',
            self::Referida => 'Referida a otro establecimiento',
            self::Otro => 'Otro',
        };
    }
}
