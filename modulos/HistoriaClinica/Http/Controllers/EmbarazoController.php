<?php

namespace Modulos\HistoriaClinica\Http\Controllers;

use App\Enums\Sexo;
use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Paciente;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modulos\HistoriaClinica\Enums\DesenlaceEmbarazo;
use Modulos\HistoriaClinica\Enums\Presentacion;
use Modulos\HistoriaClinica\Enums\RiesgoEmbarazo;
use Modulos\HistoriaClinica\Http\Requests\ControlPrenatalRequest;
use Modulos\HistoriaClinica\Http\Requests\EmbarazoRequest;
use Modulos\HistoriaClinica\Models\Embarazo;
use Modulos\HistoriaClinica\Policies\ConsultaPolicy;
use Modulos\HistoriaClinica\Services\ControlesPrenatales;

/**
 * Control prenatal (Etapa 12): captación, controles y cierre del embarazo.
 */
class EmbarazoController extends Controller
{
    public function __construct(private readonly ControlesPrenatales $prenatal) {}

    public function create(Paciente $paciente): View
    {
        $this->authorize('historia.acceder');
        abort_unless($paciente->sexo === Sexo::Femenino, 404);

        return view('historia::embarazos.crear', ['paciente' => $paciente, 'riesgos' => RiesgoEmbarazo::opciones()]);
    }

    public function store(EmbarazoRequest $request, Paciente $paciente): RedirectResponse
    {
        $this->authorize('historia.acceder');

        $embarazo = $this->prenatal->captar($paciente, ConsultaPolicy::personalDeSalud($request->user()), $request->validated());

        return redirect()->route('historia.embarazos.show', $embarazo)->with('exito', 'Embarazo captado. Registra el primer control.');
    }

    public function show(Request $request, Embarazo $embarazo): View
    {
        $this->autorizar($request, $embarazo);

        Auditoria::registrar('ver', $embarazo);
        $embarazo->load(['paciente', 'personal', 'controles.personal']);

        return view('historia::embarazos.ver', [
            'embarazo' => $embarazo,
            'edadHoy' => $embarazo->enCurso() ? $embarazo->edadGestacional(today()) : null,
            'presentaciones' => Presentacion::opciones(),
            'desenlaces' => DesenlaceEmbarazo::opciones(),
        ]);
    }

    public function control(ControlPrenatalRequest $request, Embarazo $embarazo): RedirectResponse
    {
        $this->autorizar($request, $embarazo);

        $control = $this->prenatal->registrarControl($embarazo, ConsultaPolicy::personalDeSalud($request->user()), $request->validated());

        return redirect()->route('historia.embarazos.show', $embarazo)->with('exito', "Control prenatal n.º {$control->numero} registrado.");
    }

    public function cerrar(Request $request, Embarazo $embarazo): RedirectResponse
    {
        $this->autorizar($request, $embarazo);

        $datos = $request->validate([
            'desenlace' => ['required', Rule::enum(DesenlaceEmbarazo::class)],
            'terminado_en' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.($embarazo->fum ?? $embarazo->fpp->copy()->subDays(Embarazo::DIAS_GESTACION))->toDateString()],
        ], [], ['terminado_en' => 'fecha']);

        $this->prenatal->cerrar($embarazo, DesenlaceEmbarazo::from($datos['desenlace']), CarbonImmutable::parse($datos['terminado_en']));

        return redirect()->route('historia.paciente', $embarazo->paciente_id)->with('exito', 'Embarazo cerrado.');
    }

    /** Personal de salud del mismo centro del embarazo. */
    private function autorizar(Request $request, Embarazo $embarazo): void
    {
        $this->authorize('historia.acceder');
        abort_unless($embarazo->centro_id === $request->user()->centro_id, 403);
    }
}
