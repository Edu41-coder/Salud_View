<?php

namespace Modulos\Citas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\CentroServicio;
use App\Models\Personal;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modulos\Citas\Enums\CanalCupo;
use Modulos\Citas\Enums\EstadoCupo;
use Modulos\Citas\Models\Cupo;
use Modulos\Citas\Models\Feriado;
use Modulos\Citas\Services\GeneradorCupos;

/**
 * Agenda del día: cupos por profesional, con su canal y estado.
 */
class AgendaController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Cupo::class);

        $filtros = $request->validate([
            'fecha' => ['nullable', 'date'],
            'servicio_id' => ['nullable', 'uuid'],
            'personal_id' => ['nullable', 'uuid'],
        ]);

        $centro = $request->user()->centro;
        $fecha = CarbonImmutable::parse($filtros['fecha'] ?? today());

        $cupos = Cupo::with(['personal', 'servicio', 'consultorio'])
            ->where('centro_id', $centro->id)
            ->whereDate('fecha', $fecha)
            ->when($filtros['servicio_id'] ?? null, fn ($q, $id) => $q->where('servicio_id', $id))
            ->when($filtros['personal_id'] ?? null, fn ($q, $id) => $q->where('personal_id', $id))
            ->orderBy('hora')
            ->get();

        $resumen = [];
        foreach (CanalCupo::cases() as $canal) {
            foreach (EstadoCupo::cases() as $estado) {
                $resumen[$canal->value][$estado->value] = $cupos->where('canal', $canal)->where('estado', $estado)->count();
            }
        }

        return view('citas::agenda.index', [
            'fecha' => $fecha,
            'filtros' => $filtros,
            'porProfesional' => $cupos->groupBy('personal_id'),
            'resumen' => $resumen,
            'total' => $cupos->count(),
            'feriado' => Feriado::paraDepartamento($centro->departamento)->whereDate('fecha', $fecha)->first(),
            'servicios' => CentroServicio::with('servicio')->where('centro_id', $centro->id)->get()
                ->mapWithKeys(fn (CentroServicio $cs) => [$cs->servicio_id => $cs->servicio->nombre])->all(),
            'profesionales' => Personal::where('centro_id', $centro->id)->orderBy('apellidos')->get()
                ->mapWithKeys(fn (Personal $p) => [$p->id => "{$p->apellidos}, {$p->nombres}"])->all(),
        ]);
    }

    public function generar(Request $request, GeneradorCupos $generador): RedirectResponse
    {
        $this->authorize('generar', Cupo::class);

        $creados = $generador->generar($request->user()->centro);

        return back()->with('exito', "Agenda actualizada: {$creados} cupos nuevos para los próximos ".config('citas.dias_agenda').' días.');
    }
}
