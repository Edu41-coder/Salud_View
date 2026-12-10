<?php

namespace Modulos\Referencias\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Centro;
use App\Models\Paciente;
use App\Support\PersonalDeSalud;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modulos\Referencias\Enums\Prioridad;
use Modulos\Referencias\Http\Requests\ContrarreferenciaRequest;
use Modulos\Referencias\Http\Requests\ReferenciaRequest;
use Modulos\Referencias\Models\Referencia;
use Modulos\Referencias\Services\Derivaciones;

/**
 * Referencias enviadas y recibidas, nueva referencia, hoja (ver e imprimir), llegada del
 * paciente, contrarreferencia y anulación. Solo ven una referencia el centro de origen y
 * el de destino.
 */
class ReferenciaController extends Controller
{
    public function __construct(private readonly Derivaciones $derivaciones) {}

    public function inicio(Request $request): View
    {
        $centroId = $request->user()->centro_id;
        $busqueda = trim((string) $request->query('q'));
        $lista = fn (string $columna) => Referencia::with(['paciente', 'centro', 'destino', 'contrarreferencia'])
            ->where($columna, $centroId)->latest('fecha')->limit(50)->get();

        return view('referencias::inicio', [
            'busqueda' => $busqueda,
            'pacientes' => $busqueda === '' ? collect() : Paciente::buscar($busqueda)->orderBy('apellido_paterno')->orderBy('nombres')->limit(25)->get(),
            'recibidas' => $lista('centro_destino_id'),
            'enviadas' => $lista('centro_id'),
        ]);
    }

    public function create(Request $request, Paciente $paciente): View
    {
        return view('referencias::crear', [
            'paciente' => $paciente,
            'centros' => Centro::where('activo', true)->where('id', '!=', $request->user()->centro_id)
                ->orderBy('municipio')->orderBy('nombre')->get()
                ->mapWithKeys(fn (Centro $c) => [$c->id => "{$c->nombre} ({$c->municipio})"])->all(),
            'prioridades' => Prioridad::opciones(),
        ]);
    }

    public function store(ReferenciaRequest $request, Paciente $paciente): RedirectResponse
    {
        $referencia = $this->derivaciones->enviar($paciente, PersonalDeSalud::de($request->user()), $request->validated());

        return redirect()->route('referencias.show', $referencia)->with('exito', $referencia->esExterna()
            ? 'Referencia registrada. Imprime la hoja: el destino no está en la red.'
            : 'Referencia enviada: llegará al destino cuando los dos centros sincronicen. Imprime también la hoja para el paciente.');
    }

    public function show(Request $request, Referencia $referencia): View
    {
        $this->autorizar($request, $referencia);
        Auditoria::registrar('ver', $referencia);
        $referencia->load(['paciente', 'centro', 'destino', 'contrarreferencia.centro']);
        $centroId = $request->user()->centro_id;

        return view('referencias::ver', [
            'referencia' => $referencia,
            'soyOrigen' => $referencia->centro_id === $centroId,
            'soyDestino' => $referencia->centro_destino_id === $centroId,
        ]);
    }

    public function imprimir(Request $request, Referencia $referencia): View
    {
        $this->autorizar($request, $referencia);
        Auditoria::registrar('imprimir-referencia', $referencia);
        $referencia->load(['paciente', 'centro', 'destino', 'contrarreferencia.centro']);

        return view('referencias::imprimir', ['referencia' => $referencia]);
    }

    public function recibir(Request $request, Referencia $referencia): RedirectResponse
    {
        $this->autorizar($request, $referencia);
        $this->derivaciones->recibir($referencia, PersonalDeSalud::de($request->user()));

        return redirect()->route('referencias.show', $referencia)->with('exito', 'Llegada del paciente registrada. Escribe la contrarreferencia al terminar la atención.');
    }

    public function responder(ContrarreferenciaRequest $request, Referencia $referencia): RedirectResponse
    {
        $this->autorizar($request, $referencia);
        $this->derivaciones->responder($referencia, PersonalDeSalud::de($request->user()), $request->validated());

        return redirect()->route('referencias.show', $referencia)->with('exito', 'Contrarreferencia registrada.');
    }

    public function anular(Request $request, Referencia $referencia): RedirectResponse
    {
        $this->autorizar($request, $referencia);
        $this->derivaciones->anular($referencia, PersonalDeSalud::de($request->user()));

        return redirect()->route('referencias.show', $referencia)->with('exito', 'Referencia anulada.');
    }

    private function autorizar(Request $request, Referencia $referencia): void
    {
        $centroId = $request->user()->centro_id;
        abort_unless($referencia->centro_id === $centroId || $referencia->centro_destino_id === $centroId, 403);
    }
}
