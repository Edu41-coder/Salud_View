<?php

namespace Modulos\Citas\Exceptions;

use Illuminate\Http\RedirectResponse;
use RuntimeException;

/**
 * Una acción de ventanilla o consultorio que no se puede hacer (sin cupos, turno en
 * otro estado...). Vuelve a la página anterior con el mensaje para el usuario.
 */
class OperacionNoPermitida extends RuntimeException
{
    public function render(): RedirectResponse
    {
        return back()->withErrors(['turno' => $this->getMessage()])->withInput();
    }
}
