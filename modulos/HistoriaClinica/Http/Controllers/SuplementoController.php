<?php

namespace Modulos\HistoriaClinica\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Paciente;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modulos\HistoriaClinica\Models\EntregaSuplemento;
use Modulos\HistoriaClinica\Policies\ConsultaPolicy;
use Modulos\HistoriaClinica\Services\ControlesCrecimiento;
use Modulos\HistoriaClinica\Services\Suplementos;

/**
 * Suplementos del menor de 5 años (Etapa 15): el esquema con el estado de cada dosis y la
 * entrega. Las entregas de otros centros también cuentan (el esquema es del niño).
 */
class SuplementoController extends Controller
{
    public function __construct(private readonly Suplementos $suplementos) {}

    public function show(Paciente $paciente): View
    {
        $this->authorize('historia.acceder');

        $entregas = EntregaSuplemento::with('personal')->where('paciente_id', $paciente->id)->get();

        return view('historia::suplementos', [
            'paciente' => $paciente,
            'estado' => $this->suplementos->estado($paciente, $entregas),
            'menorDeCinco' => $paciente->fecha_nacimiento !== null
                && $paciente->fecha_nacimiento->diffInDays(today()) <= ControlesCrecimiento::EDAD_MAXIMA_DIAS,
        ]);
    }

    public function store(Request $request, Paciente $paciente): RedirectResponse
    {
        $this->authorize('historia.acceder');

        $datos = $request->validate([
            'dosis' => ['required', 'string', 'regex:/^[A-Z0-9_-]{1,20}\|\d{1,3}$/'],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
        ]);
        [$suplemento, $dosis] = explode('|', $datos['dosis']);

        $entrega = $this->suplementos->entregar($paciente, ConsultaPolicy::personalDeSalud($request->user()), $suplemento, (int) $dosis, $datos['fecha']);

        return redirect()->route('historia.suplementos', $paciente)->with('exito', 'Entrega registrada ('.$entrega->suplemento.', dosis '.$entrega->dosis.').');
    }
}
