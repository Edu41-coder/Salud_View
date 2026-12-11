<?php

namespace Modulos\HistoriaClinica\Enums;

use App\Enums\ConEtiquetas;

/** Quién atendió el parto (Etapa 15). */
enum AtendidoPor: string
{
    use ConEtiquetas;

    case Medico = 'medico';
    case Enfermeria = 'enfermeria';
    case Partera = 'partera';
    case Familiar = 'familiar';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Medico => 'Médico',
            self::Enfermeria => 'Enfermería',
            self::Partera => 'Partera tradicional',
            self::Familiar => 'Familiar',
            self::Otro => 'Otra persona o sin atención',
        };
    }
}
