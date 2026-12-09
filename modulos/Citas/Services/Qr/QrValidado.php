<?php

namespace Modulos\Citas\Services\Qr;

use Modulos\Citas\Models\Cita;

/**
 * Resultado de una validación correcta: la cita es auténtica y pertenece a quien
 * tiene ese documento.
 */
final readonly class QrValidado
{
    public function __construct(
        public DatosQr $datos,
        public string $documento,
        /** La cita local; null si todavía no llegó por la sincronización. */
        public ?Cita $cita,
        /** 'qr' o 'codigo' (código corto escrito a mano). */
        public string $metodo = 'qr',
    ) {}

    public function sincronizada(): bool
    {
        return $this->cita !== null;
    }
}
