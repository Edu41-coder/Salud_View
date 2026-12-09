<?php

namespace Modulos\Citas\Exceptions;

use Illuminate\Http\RedirectResponse;
use RuntimeException;

/**
 * Un QR o código corto que no se acepta (alterado, de otro centro, de otro día, ya usado...).
 * El mensaje es para el personal de ventanilla.
 */
class QrRechazado extends RuntimeException
{
    public function render(): RedirectResponse
    {
        return redirect()->route('citas.qr.index')->withErrors(['qr' => $this->getMessage()]);
    }
}
