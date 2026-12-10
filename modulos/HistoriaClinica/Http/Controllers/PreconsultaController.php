<?php

namespace Modulos\HistoriaClinica\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Paciente;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Modulos\HistoriaClinica\Http\Requests\PreconsultaRequest;
use Modulos\HistoriaClinica\Policies\ConsultaPolicy;
use Modulos\HistoriaClinica\Services\Preconsultas;

/**
 * Preconsulta de enfermería (Etapa 12): signos vitales antes de pasar al consultorio.
 */
class PreconsultaController extends Controller
{
    public function __construct(private readonly Preconsultas $preconsultas) {}

    public function create(Paciente $paciente): View
    {
        $this->authorize('historia.acceder');

        return view('historia::preconsultas.crear', ['paciente' => $paciente]);
    }

    public function store(PreconsultaRequest $request, Paciente $paciente): RedirectResponse
    {
        $this->authorize('historia.acceder');

        $this->preconsultas->registrar($paciente, ConsultaPolicy::personalDeSalud($request->user()), $request->validated());

        return redirect()->route('historia.inicio')
            ->with('exito', 'Preconsulta registrada: los signos pasarán a la consulta del médico de hoy.');
    }
}
