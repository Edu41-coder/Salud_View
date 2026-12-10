<?php

namespace Modulos\Farmacia\Enums;

use App\Enums\ConEtiquetas;

/**
 * Movimientos del kárdex. La cantidad del movimiento lleva signo: + entra, − sale.
 */
enum TipoMovimiento: string
{
    use ConEtiquetas;

    case Ingreso = 'ingreso';
    case Dispensacion = 'dispensacion';
    case Ajuste = 'ajuste';
    case Baja = 'baja';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Ingreso => 'Ingreso',
            self::Dispensacion => 'Entrega a paciente',
            self::Ajuste => 'Ajuste por inventario',
            self::Baja => 'Baja',
        };
    }
}
