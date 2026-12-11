<?php

namespace Modulos\HistoriaClinica\Enums;

use App\Enums\ConEtiquetas;

/** Método de planificación familiar elegido en el puerperio (Etapa 15). */
enum MetodoAnticonceptivo: string
{
    use ConEtiquetas;

    case Ninguno = 'ninguno';
    case Condon = 'condon';
    case Oral = 'oral';
    case Inyectable = 'inyectable';
    case Diu = 'diu';
    case Implante = 'implante';
    case Ligadura = 'ligadura';
    case Mela = 'mela';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Ninguno => 'Ninguno por ahora',
            self::Condon => 'Condón',
            self::Oral => 'Píldora',
            self::Inyectable => 'Inyectable',
            self::Diu => 'DIU (T de cobre)',
            self::Implante => 'Implante subdérmico',
            self::Ligadura => 'Ligadura de trompas',
            self::Mela => 'MELA (lactancia)',
            self::Otro => 'Otro',
        };
    }
}
