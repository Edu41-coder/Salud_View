<?php

namespace App\Notificaciones;

/**
 * Lo que se envía al paciente. El texto lo arma el módulo y debe ser breve (cabe en un
 * SMS) y llevar lo mínimo: nada de diagnósticos ni datos clínicos.
 */
final readonly class Aviso
{
    public function __construct(
        public string $celular,
        public string $texto,
    ) {}
}
