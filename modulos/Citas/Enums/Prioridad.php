<?php

namespace Modulos\Citas\Enums;

use App\Enums\ConEtiquetas;

/**
 * Atención preferente en la cola.
 */
enum Prioridad: string
{
    use ConEtiquetas;

    case Embarazada = 'embarazada';
    case AdultoMayor = 'adulto_mayor';
    case Discapacidad = 'discapacidad';
    case Emergencia = 'emergencia';

    /** Edad desde la que se considera adulto mayor (Ley 369 del Adulto Mayor). */
    public const EDAD_ADULTO_MAYOR = 60;

    public function etiqueta(): string
    {
        return match ($this) {
            self::Embarazada => 'Mujer embarazada',
            self::AdultoMayor => 'Adulto mayor (60+)',
            self::Discapacidad => 'Persona con discapacidad',
            self::Emergencia => 'Emergencia',
        };
    }

    /**
     * Orden en la cola: las emergencias primero, luego el resto de prioridades.
     */
    public function nivel(): int
    {
        return $this === self::Emergencia ? 2 : 1;
    }
}
