<?php

namespace App\Enums;

enum Idioma: string
{
    use ConEtiquetas;

    case Castellano = 'es';
    case Quechua = 'qu';
    case Aymara = 'ay';
    case Guarani = 'gn';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Castellano => 'Castellano',
            self::Quechua => 'Quechua',
            self::Aymara => 'Aymara',
            self::Guarani => 'Guaraní',
        };
    }
}
