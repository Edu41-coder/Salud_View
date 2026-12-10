<?php

namespace Modulos\HistoriaClinica\Listeners;

use App\Events\CitaAtendida;
use Modulos\HistoriaClinica\Services\RegistroConsultas;

/**
 * Cuando el consultorio (módulo Citas) termina una atención, la historia clínica la
 * vincula con la consulta escrita o deja un borrador pendiente para el profesional.
 */
class RegistrarAtencion
{
    public function __construct(private readonly RegistroConsultas $registro) {}

    public function handle(CitaAtendida $evento): void
    {
        $this->registro->registrarAtencion($evento->citaId, $evento->pacienteId, $evento->personalId, $evento->centroId, $evento->servicioId);
    }
}
