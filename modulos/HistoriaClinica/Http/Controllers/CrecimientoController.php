<?php

namespace Modulos\HistoriaClinica\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Paciente;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modulos\HistoriaClinica\Enums\IndicadorOms;
use Modulos\HistoriaClinica\Enums\Medicion;
use Modulos\HistoriaClinica\Http\Requests\CrecimientoRequest;
use Modulos\HistoriaClinica\Models\ControlCrecimiento;
use Modulos\HistoriaClinica\Policies\ConsultaPolicy;
use Modulos\HistoriaClinica\Services\ControlesCrecimiento;
use Modulos\HistoriaClinica\Services\PuntajeZ;

/**
 * Control de crecimiento del menor de 5 años (Etapa 12): registro, puntajes Z y gráficas
 * con las curvas de la OMS (si se importaron sus tablas).
 */
class CrecimientoController extends Controller
{
    public function show(Request $request, Paciente $paciente, PuntajeZ $puntaje): View
    {
        $this->authorize('historia.acceder');

        Auditoria::registrar('ver-crecimiento', $paciente);
        $controles = ControlCrecimiento::with('personal')
            ->where('paciente_id', $paciente->id)->where('centro_id', $request->user()->centro_id)
            ->orderBy('fecha')->get();

        $edadMeses = $paciente->fecha_nacimiento ? (int) $paciente->fecha_nacimiento->diffInMonths(today()) : 0;
        $meses = $edadMeses < 21 ? 24 : 60;
        $mesDe = fn (ControlCrecimiento $c) => round($c->edad_dias / 30.4375, 1);

        return view('historia::crecimiento', [
            'paciente' => $paciente,
            'controles' => $controles,
            'ultimo' => $controles->last(),
            'puedeRegistrar' => $paciente->fecha_nacimiento !== null
                && $paciente->fecha_nacimiento->diffInDays(today()) <= ControlesCrecimiento::EDAD_MAXIMA_DIAS,
            'conTablas' => $puntaje->disponible(),
            'meses' => $meses,
            'graficas' => [
                ['titulo' => 'Peso para la edad', 'unidad' => 'kg',
                    'curvas' => $puntaje->curvas(IndicadorOms::PesoEdad, $paciente->sexo, $meses),
                    'puntos' => $controles->map(fn ($c) => [$mesDe($c), (float) $c->peso])->all()],
                ['titulo' => 'Longitud/talla para la edad', 'unidad' => 'cm',
                    'curvas' => $puntaje->curvas(IndicadorOms::TallaEdad, $paciente->sexo, $meses),
                    'puntos' => $controles->map(fn ($c) => [$mesDe($c), (float) $c->talla])->all()],
            ],
            'mediciones' => Medicion::opciones(),
        ]);
    }

    public function store(CrecimientoRequest $request, Paciente $paciente, ControlesCrecimiento $crecimiento): RedirectResponse
    {
        $this->authorize('historia.acceder');

        $crecimiento->registrar($paciente, ConsultaPolicy::personalDeSalud($request->user()), $request->validated());

        return redirect()->route('historia.crecimiento', $paciente)->with('exito', 'Control de crecimiento registrado.');
    }
}
