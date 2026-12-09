<?php

namespace Modulos\Citas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\CentroServicio;
use App\Models\Paciente;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modulos\Citas\Enums\CanalOrigen;
use Modulos\Citas\Enums\EstadoCita;
use Modulos\Citas\Enums\Prioridad;
use Modulos\Citas\Models\Cita;
use Modulos\Citas\Services\Qr\FirmaQr;
use Modulos\Citas\Services\Qr\ImagenQr;
use Modulos\Citas\Services\ReservadorCitas;

/**
 * Reservas para otro día (por teléfono o en persona) con comprobante de QR.
 */
class ReservaController extends Controller
{
    public function __construct(private readonly ReservadorCitas $reservador) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Cita::class);

        $fecha = $request->date('fecha') ?? today();

        return view('citas::reservas.index', [
            'fecha' => $fecha,
            'citas' => Cita::with(['paciente', 'cupo.servicio', 'cupo.personal'])
                ->where('centro_id', $request->user()->centro_id)
                ->whereIn('estado', [EstadoCita::Reservada, EstadoCita::Confirmada])
                ->whereHas('cupo', fn (Builder $q) => $q->whereDate('fecha', $fecha))
                ->get()
                ->sortBy('cupo.hora'),
        ]);
    }

    public function create(Request $request, Paciente $paciente): View
    {
        $this->authorize('create', Cita::class);

        $centroId = $request->user()->centro_id;
        $servicios = CentroServicio::with('servicio')->activos()->where('centro_id', $centroId)->orderBy('prefijo_turno')->get()
            ->mapWithKeys(fn (CentroServicio $cs) => [$cs->servicio_id => "{$cs->prefijo_turno} · {$cs->servicio->nombre}"])->all();
        $servicioId = array_key_exists((string) $request->query('servicio_id'), $servicios) ? $request->query('servicio_id') : null;
        $prioridad = Prioridad::tryFrom((string) $request->query('prioridad'));

        return view('citas::reservas.create', [
            'paciente' => $paciente,
            'servicios' => $servicios,
            'servicioId' => $servicioId,
            'prioridad' => $prioridad,
            'prioridades' => Prioridad::opciones(),
            'cupos' => $servicioId ? $this->reservador->cuposLibres($centroId, $servicioId, $prioridad)->groupBy(fn ($c) => $c->fecha->toDateString()) : collect(),
        ]);
    }

    public function store(Request $request, Paciente $paciente): RedirectResponse
    {
        $this->authorize('create', Cita::class);

        $datos = $request->validate([
            'cupo_id' => ['required', 'uuid'],
            'canal_origen' => ['required', Rule::in([CanalOrigen::Telefono->value, CanalOrigen::Ventanilla->value])],
            'prioridad' => ['nullable', Rule::enum(Prioridad::class)],
        ]);

        $cita = $this->reservador->reservar(
            $paciente,
            $request->user()->centro,
            $datos['cupo_id'],
            CanalOrigen::from($datos['canal_origen']),
            isset($datos['prioridad']) ? Prioridad::from($datos['prioridad']) : null,
            $request->user(),
        );

        return redirect()->route('citas.reservas.comprobante', $cita)->with('exito', 'Cita reservada.');
    }

    /**
     * Comprobante para imprimir o mostrar en el celular: QR, código corto y datos de la cita.
     * Sin nombre ni CI del paciente.
     */
    public function comprobante(Cita $cita, FirmaQr $firma, ImagenQr $imagen): View
    {
        $this->authorize('view', $cita);

        $cita->load(['paciente', 'centro', 'cupo.servicio', 'cupo.consultorio', 'cupo.personal']);
        Auditoria::registrar('ver', $cita);

        return view('citas::reservas.comprobante', [
            'cita' => $cita,
            'svg' => $imagen->svg($firma->paraCita($cita)->texto()),
        ]);
    }

    public function cancelar(Cita $cita): RedirectResponse
    {
        $this->authorize('cancelar', $cita);

        $this->reservador->cancelar($cita);

        return redirect()->route('citas.reservas.index', ['fecha' => $cita->cupo->fecha->toDateString()])
            ->with('exito', 'Cita cancelada. El horario volvió a estar disponible.');
    }
}
