<?php

namespace Modulos\Citas\Exceptions;

use Modulos\Citas\Services\Qr\DatosQr;
use RuntimeException;

/**
 * La cita del QR todavía no está en la base local: para verificar la firma hay que
 * escribir el CI del carnet físico.
 */
class QrRequiereDocumento extends RuntimeException
{
    public function __construct(public readonly DatosQr $datos, string $mensaje = '')
    {
        parent::__construct($mensaje ?: 'La cita todavía no llegó a este centro. Escribe el CI del carnet del paciente para verificarla.');
    }
}
