<?php

namespace Modulos\Farmacia\Enums;

use App\Enums\ConEtiquetas;

enum OrigenReceta: string
{
    use ConEtiquetas;

    case Historia = 'historia';
    case Papel = 'papel';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Historia => 'Historia clínica',
            self::Papel => 'Receta en papel',
        };
    }
}
