<?php

namespace Modulos\HistoriaClinica\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Paciente;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modulos\HistoriaClinica\Http\Requests\PreconsultaRequest;
use Modulos\HistoriaClinica\Policies\ConsultaPolicy;
use Modulos\HistoriaClinica\Services\Preconsultas;

/**
 * Preconsulta de enfermería (Etapa 12): signos vitales antes de pasar al consultorio.
 */
class PreconsultaController extends Controller
{
    public function __construct(private readonly Preconsultas $preconsultas) {}

    public function create(Request $request, Paciente $paciente): View
    {
        $this->authorize('historia.acceder');

        return view('historia::preconsultas.crear', ['paciente' => $paciente, 'volver' => self::volver($request)]);
    }

    public function store(PreconsultaRequest $request, Paciente $paciente): RedirectResponse
    {
        $this->authorize('historia.acceder');

        $this->preconsultas->registrar($paciente, ConsultaPolicy::personalDeSalud($request->user()), $request->validated());

        $volver = self::volver($request);

        return ($volver ? redirect()->to($volver) : redirect()->route('historia.inicio'))
            ->with('exito', 'Preconsulta registrada: los signos pasarán a la consulta del médico de hoy.');
    }

    /**
     * Pantalla a la que volver después (p. ej. la cola de enfermería de Citas). Solo una
     * dirección de esta misma aplicación: nunca se redirige a otro sitio.
     */
    private static function volver(Request $request): ?string
    {
        $volver = $request->input('volver');

        return is_string($volver) && str_starts_with($volver, url('/').'/') ? $volver : null;
    }
}
