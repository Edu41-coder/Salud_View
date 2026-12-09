<?php

namespace Modulos\Citas\Http\Controllers;

use App\Enums\Rol;
use App\Http\Controllers\Controller;
use App\Models\Personal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modulos\Citas\Enums\EstadoTurno;
use Modulos\Citas\Models\Turno;
use Modulos\Citas\Services\AtencionTurnos;
use Modulos\Citas\Services\IndicadoresDia;

/**
 * Consultorio: la cola del profesional y los botones para llamar y atender.
 */
class ConsultorioController extends Controller
{
    public function __construct(private readonly AtencionTurnos $atencion) {}

    public function index(Request $request, IndicadoresDia $indicadores): View
    {
        $this->authorize('consultorio', Turno::class);

        $profesional = $this->profesional($request);
        $centroId = $request->user()->centro_id;

        $cola = $profesional
            ? Turno::with(['servicio', 'cita.paciente'])->delDia($centroId)->where('personal_id', $profesional->id)
            : null;

        return view('citas::consultorio.index', [
            'profesional' => $profesional,
            'esAdmin' => $request->user()->tieneRol(Rol::AdminCentro),
            'profesionales' => Personal::activos()->where('centro_id', $centroId)->orderBy('apellidos')->get()
                ->mapWithKeys(fn (Personal $p) => [$p->id => "{$p->apellidos}, {$p->nombres}"])->all(),
            'actual' => $profesional ? (clone $cola)->whereIn('estado', [EstadoTurno::Llamado, EstadoTurno::EnAtencion])->first() : null,
            'enEspera' => $profesional ? (clone $cola)->where('estado', EstadoTurno::EnEspera)->enOrdenDeAtencion()->get() : collect(),
            'terminados' => $profesional ? (clone $cola)->whereIn('estado', [EstadoTurno::Atendido, EstadoTurno::Ausente])->orderByDesc('updated_at')->limit(10)->get() : collect(),
            'indicadores' => $profesional ? $indicadores->calcular($centroId, $profesional->id) : null,
        ]);
    }

    public function llamar(Request $request): RedirectResponse
    {
        $this->authorize('consultorio', Turno::class);

        $profesional = $this->profesional($request);
        abort_unless($profesional, 403, 'Tu cuenta no está vinculada a un profesional.');

        $turno = $this->atencion->llamarSiguiente($profesional);

        return $this->volver($request)->with('exito', "Llamando al turno {$turno->numero}.");
    }

    public function accion(Request $request, Turno $turno, string $accion): RedirectResponse
    {
        $this->authorize('atender', $turno);

        match ($accion) {
            'volver-a-llamar' => $this->atencion->volverALlamar($turno),
            'atender' => $this->atencion->iniciarAtencion($turno),
            'finalizar' => $this->atencion->finalizar($turno),
            'ausente' => $this->atencion->marcarAusente($turno),
        };

        $mensaje = match ($accion) {
            'volver-a-llamar' => "Turno {$turno->numero} llamado otra vez.",
            'atender' => "Atendiendo el turno {$turno->numero}.",
            'finalizar' => "Turno {$turno->numero} atendido.",
            'ausente' => "Turno {$turno->numero} marcado como ausente.",
        };

        return $this->volver($request)->with('exito', $mensaje);
    }

    /**
     * El médico ve su propia cola; el administrador elige un profesional del centro.
     */
    private function profesional(Request $request): ?Personal
    {
        $usuario = $request->user();

        if ($usuario->tieneRol(Rol::AdminCentro) && $request->filled('personal_id')) {
            return Personal::where('centro_id', $usuario->centro_id)->find($request->input('personal_id'));
        }

        return Personal::where('user_id', $usuario->id)->where('centro_id', $usuario->centro_id)->first();
    }

    private function volver(Request $request): RedirectResponse
    {
        return redirect()->route('citas.consultorio.index', array_filter(['personal_id' => $request->input('personal_id')]));
    }
}
