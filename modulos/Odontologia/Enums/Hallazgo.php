<?php

namespace Modulos\Odontologia\Enums;

use App\Enums\ConEtiquetas;

/**
 * Hallazgos del odontograma. Los de cara se marcan en una superficie; los demás, en la
 * pieza entera.
 */
enum Hallazgo: string
{
    use ConEtiquetas;

    case Caries = 'caries';
    case Obturado = 'obturado';
    case Sellante = 'sellante';
    case Ausente = 'ausente';
    case ExtraccionIndicada = 'extraccion';
    case Corona = 'corona';
    case Endodoncia = 'endodoncia';
    case Fractura = 'fractura';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Caries => 'Caries',
            self::Obturado => 'Obturado',
            self::Sellante => 'Sellante',
            self::Ausente => 'Ausente',
            self::ExtraccionIndicada => 'Extracción indicada',
            self::Corona => 'Corona',
            self::Endodoncia => 'Endodoncia',
            self::Fractura => 'Fractura',
        };
    }

    public function deCara(): bool
    {
        return in_array($this, [self::Caries, self::Obturado, self::Sellante], true);
    }

    /** Color en el odontograma (rojo = por tratar, azul = tratado, como en la ficha de papel). */
    public function color(): string
    {
        return match ($this) {
            self::Caries, self::ExtraccionIndicada, self::Fractura => '#dc2626',
            self::Obturado, self::Corona, self::Endodoncia => '#2563eb',
            self::Sellante => '#059669',
            self::Ausente => '#475569',
        };
    }
}
