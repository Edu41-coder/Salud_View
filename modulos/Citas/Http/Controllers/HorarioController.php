<?php

namespace Modulos\Citas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\CentroServicio;
use App\Models\Consultorio;
use App\Models\Personal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modulos\Citas\Http\Requests\HorarioRequest;
use Modulos\Citas\Models\Horario;
use Modulos\Citas\Services\GeneradorCupos;

/**
 * Horarios semanales de atención de los profesionales del centro.
 */
class HorarioController extends Controller
{
    public function __construct(private readonly GeneradorCupos $generador) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Horario::class);

        return view('citas::horarios.index', [
            'horarios' => Horario::with(['personal', 'servicio', 'consultorio'])
                ->where('centro_id', $request->user()->centro_id)
                ->orderBy('dia_semana')->orderBy('hora_inicio')
                ->get()
                ->groupBy('dia_semana'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Horario::class);

        $horario = new Horario([
            'dia_semana' => 1,
            'hora_inicio' => '08:00',
            'hora_fin' => '12:00',
            'duracion_min' => 20,
            'cupos_online' => 4,
            'cupos_presencial' => 6,
            'cupos_prioridad' => 2,
            'vigente_desde' => today(),
        ]);

        return view('citas::horarios.form', ['horario' => $horario] + $this->opciones($request));
    }

    public function store(HorarioRequest $request): RedirectResponse
    {
        $this->authorize('create', Horario::class);

        $horario = Horario::create($request->validated() + ['centro_id' => $request->user()->centro_id]);
        $creados = $this->generador->regenerarHorario($horario);

        return redirect()->route('citas.horarios.index')->with('exito', "Horario creado. Se generaron {$creados} cupos en la agenda.");
    }

    public function edit(Request $request, Horario $horario): View
    {
        $this->authorize('update', $horario);

        return view('citas::horarios.form', ['horario' => $horario] + $this->opciones($request));
    }

    public function update(HorarioRequest $request, Horario $horario): RedirectResponse
    {
        $this->authorize('update', $horario);

        $horario->update($request->validated());
        // Los cupos futuros no reservados se rehacen con el horario nuevo.
        $this->generador->regenerarHorario($horario);

        return redirect()->route('citas.horarios.index')->with('exito', 'Horario actualizado. La agenda se recalculó.');
    }

    public function destroy(Horario $horario): RedirectResponse
    {
        $this->authorize('delete', $horario);

        $horario->delete();
        $this->generador->eliminarFuturosNoReservados($horario);

        return redirect()->route('citas.horarios.index')->with('exito', 'Horario eliminado.');
    }

    private function opciones(Request $request): array
    {
        $centroId = $request->user()->centro_id;

        return [
            'dias' => Horario::DIAS,
            'profesionales' => Personal::activos()->where('centro_id', $centroId)
                ->orderBy('apellidos')->get()
                ->mapWithKeys(fn (Personal $p) => [$p->id => "{$p->apellidos}, {$p->nombres} ({$p->profesion->etiqueta()})"])
                ->all(),
            'servicios' => CentroServicio::with('servicio')->activos()->where('centro_id', $centroId)->get()
                ->mapWithKeys(fn (CentroServicio $cs) => [$cs->servicio_id => "{$cs->prefijo_turno} · {$cs->servicio->nombre}"])
                ->all(),
            'consultorios' => Consultorio::activos()->where('centro_id', $centroId)
                ->orderBy('nombre')->pluck('nombre', 'id')->all(),
        ];
    }
}
