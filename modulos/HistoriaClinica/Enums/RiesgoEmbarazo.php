<?php

namespace Modulos\HistoriaClinica\Enums;

use App\Enums\ConEtiquetas;

enum RiesgoEmbarazo: string
{
    use ConEtiquetas;

    case Bajo = 'bajo';
    case Alto = 'alto';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Bajo => 'Bajo riesgo',
            self::Alto => 'Alto riesgo',
        };
    }
}
