<?php

namespace Modulos\Citas\Enums;

use App\Enums\ConEtiquetas;

enum EstadoCupo: string
{
    use ConEtiquetas;

    case Libre = 'libre';
    case Reservado = 'reservado';
    case Bloqueado = 'bloqueado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Libre => 'Libre',
            self::Reservado => 'Reservado',
            self::Bloqueado => 'Bloqueado',
        };
    }
}
