<?php

namespace Modulos\HistoriaClinica\Enums;

use App\Enums\ConEtiquetas;

/** Vía del parto (Etapa 15). */
enum TipoParto: string
{
    use ConEtiquetas;

    case Vaginal = 'vaginal';
    case Cesarea = 'cesarea';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Vaginal => 'Parto vaginal',
            self::Cesarea => 'Cesárea',
        };
    }
}
