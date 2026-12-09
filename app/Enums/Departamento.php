<?php

namespace App\Enums;

enum Departamento: string
{
    use ConEtiquetas;

    case LaPaz = 'LP';
    case Oruro = 'OR';
    case Potosi = 'PT';
    case Cochabamba = 'CB';
    case Chuquisaca = 'CH';
    case Tarija = 'TJ';
    case SantaCruz = 'SC';
    case Beni = 'BN';
    case Pando = 'PD';

    public function etiqueta(): string
    {
        return match ($this) {
            self::LaPaz => 'La Paz',
            self::Oruro => 'Oruro',
            self::Potosi => 'Potosí',
            self::Cochabamba => 'Cochabamba',
            self::Chuquisaca => 'Chuquisaca',
            self::Tarija => 'Tarija',
            self::SantaCruz => 'Santa Cruz',
            self::Beni => 'Beni',
            self::Pando => 'Pando',
        };
    }
}
