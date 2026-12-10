<?php

namespace Modulos\HistoriaClinica\Enums;

use App\Enums\ConEtiquetas;

enum TipoDiagnostico: string
{
    use ConEtiquetas;

    case Presuntivo = 'presuntivo';
    case Definitivo = 'definitivo';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Presuntivo => 'Presuntivo',
            self::Definitivo => 'Definitivo',
        };
    }
}
