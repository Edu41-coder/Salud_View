<?php

namespace App\Enums;

enum Sexo: string
{
    use ConEtiquetas;

    case Femenino = 'F';
    case Masculino = 'M';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Femenino => 'Femenino',
            self::Masculino => 'Masculino',
        };
    }
}
