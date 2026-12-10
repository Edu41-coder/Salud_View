<?php

namespace Modulos\HistoriaClinica\Enums;

use App\Enums\ConEtiquetas;

enum Presentacion: string
{
    use ConEtiquetas;

    case Cefalica = 'cefalica';
    case Podalica = 'podalica';
    case Transversa = 'transversa';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Cefalica => 'Cefálica',
            self::Podalica => 'Podálica',
            self::Transversa => 'Transversa',
        };
    }
}
