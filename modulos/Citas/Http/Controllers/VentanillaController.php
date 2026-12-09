<?php

namespace Modulos\Citas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\CentroServicio;
use App\Models\Paciente;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modulos\Citas\Enums\Prioridad;
use Modulos\Citas\Models\Turno;
use Modulos\Citas\Services\EmisorTurnos;
use Modulos\Citas\Services\IndicadoresDia;

/**
 * Ventanilla de admisión: busca al paciente, le asigna una ficha y le entrega su número.
 */
class VentanillaController extends Controller
{
    public function __construct(private readonly EmisorTurnos $emisor) {}

    public function index(Request $request, IndicadoresDia $indicadores): View|RedirectResponse
    {
        $this->authorize('ventanilla', Turno::class);

        // Vuelta desde "Registrar paciente": seguir con ese paciente.
        if ($request->filled('paciente') && Paciente::whereKey($request->query('paciente'))->exists()) {
            return redirect()->route('citas.ventanilla.paciente', $request->query('paciente'));
        }

        $centroId = $request->user()->centro_id;
        $busqueda = trim((string) $request->query('q'));

        return view('citas::ventanilla.index', [
            'busqueda' => $busqueda,
            'pacientes' => $busqueda === '' ? collect() : Paciente::buscar($busqueda)->orderBy('apellido_paterno')->limit(10)->get(),
            'turnos' => Turno::with(['servicio', 'consultorio', 'cita.paciente'])
                ->delDia($centroId)
                ->orderByDesc('created_at')
                ->limit(50)
                ->get(),
            'indicadores' => $indicadores->calcular($centroId),
            'servicios' => $this->servicios($centroId),
        ]);
    }

    public function paciente(Request $request, Paciente $paciente): View
    {
        $this->authorize('ventanilla', Turno::class);

        Auditoria::registrar('ver', $paciente);

        return view('citas::ventanilla.paciente', [
            'paciente' => $paciente,
            'servicios' => $this->servicios($request->user()->centro_id),
            'prioridades' => Prioridad::opciones(),
            'prioridadSugerida' => $paciente->edad >= Prioridad::EDAD_ADULTO_MAYOR ? Prioridad::AdultoMayor->value : null,
        ]);
    }

    public function emitir(Request $request, Paciente $paciente): RedirectResponse
    {
        $this->authorize('ventanilla', Turno::class);

        $datos = $request->validate([
            'servicio_id' => ['required', 'uuid'],
            'prioridad' => ['nullable', Rule::enum(Prioridad::class)],
        ]);

        $turno = $this->emisor->emitir(
            $paciente,
            $request->user()->centro,
            $datos['servicio_id'],
            isset($datos['prioridad']) ? Prioridad::from($datos['prioridad']) : null,
            $request->user(),
        );

        return redirect()->route('citas.ventanilla.emitido', $turno);
    }

    public function emitido(Turno $turno): View
    {
        $this->authorize('verTicket', $turno);

        $turno->load(['servicio', 'consultorio', 'personal']);

        return view('citas::ventanilla.emitido', ['turno' => $turno, 'estimacion' => $this->emisor->estimacion($turno)]);
    }

    public function ticket(Turno $turno): View
    {
        $this->authorize('verTicket', $turno);

        $turno->load(['servicio', 'consultorio']);

        return view('citas::ventanilla.ticket', [
            'turno' => $turno,
            'centro' => request()->user()->centro,
            'estimacion' => $this->emisor->estimacion($turno),
        ]);
    }

    public function cancelar(Turno $turno): RedirectResponse
    {
        $this->authorize('cancelar', $turno);

        $this->emisor->cancelar($turno);

        return redirect()->route('citas.ventanilla.index')->with('exito', "Turno {$turno->numero} cancelado. La ficha volvió a estar disponible.");
    }

    /**
     * Servicios del centro con las fichas que quedan hoy.
     *
     * @return list<array{id: string, nombre: string, prefijo: string, presencial: int, prioridad: int}>
     */
    private function servicios(string $centroId): array
    {
        $disponibles = $this->emisor->disponibilidad($centroId);

        return CentroServicio::with('servicio')->activos()->where('centro_id', $centroId)->orderBy('prefijo_turno')->get()
            ->map(fn (CentroServicio $cs) => [
                'id' => $cs->servicio_id,
                'nombre' => $cs->servicio->nombre,
                'prefijo' => $cs->prefijo_turno,
                'presencial' => $disponibles[$cs->servicio_id]['presencial'] ?? 0,
                'prioridad' => $disponibles[$cs->servicio_id]['prioridad'] ?? 0,
            ])->all();
    }
}
