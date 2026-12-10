<?php

namespace Modulos\HistoriaClinica\Enums;

use App\Enums\ConEtiquetas;

/** Cómo se midió al niño: los patrones de la OMS usan longitud (acostado) antes de los 2 años. */
enum Medicion: string
{
    use ConEtiquetas;

    case Acostado = 'acostado';
    case DePie = 'de_pie';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Acostado => 'Acostado (longitud)',
            self::DePie => 'De pie (estatura)',
        };
    }
}
