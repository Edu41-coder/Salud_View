<?php

namespace Modulos\Citas\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modulos\Citas\Enums\EstadoTurno;
use Modulos\Citas\Models\Turno;

/**
 * Cola del día para enfermería (Etapa 18): los pacientes que esperan en cada consultorio,
 * en orden de atención, para tomarles la preconsulta antes de que los llame el médico.
 * Muestra nombres: es una pantalla del personal, nunca la del pasillo. El enlace a la
 * preconsulta lo pone Historia Clínica (AccionesPaciente), si está activa.
 */
class ColaEnfermeriaController extends Controller
{
    public function __invoke(Request $request): View
    {
        $this->authorize('enfermeria', Turno::class);

        $turnos = Turno::with(['consultorio', 'personal', 'servicio', 'cita.paciente'])
            ->delDia($request->user()->centro_id)
            ->whereIn('estado', [EstadoTurno::EnEspera, EstadoTurno::Llamado])
            ->enOrdenDeAtencion()
            ->get();

        return view('citas::enfermeria.index', [
            'colas' => $turnos->groupBy('personal_id'),
        ]);
    }
}
