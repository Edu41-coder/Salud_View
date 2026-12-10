<?php

namespace Modulos\Farmacia\Listeners;

use App\Events\RecetaEmitida;
use Modulos\Farmacia\Services\RecepcionRecetas;

/**
 * La historia clínica cerró una consulta con receta: queda por entregar en la farmacia.
 */
class RecibirReceta
{
    public function __construct(private readonly RecepcionRecetas $recepcion) {}

    public function handle(RecetaEmitida $evento): void
    {
        $this->recepcion->desdeHistoria($evento);
    }
}
