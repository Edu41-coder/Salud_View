<?php

namespace Modulos\Citas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\CentroServicio;
use App\Models\Paciente;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modulos\Citas\Exceptions\QrRechazado;
use Modulos\Citas\Exceptions\QrRequiereDocumento;
use Modulos\Citas\Models\Cita;
use Modulos\Citas\Services\Qr\CanjeadorQr;
use Modulos\Citas\Services\Qr\FirmaQr;
use Modulos\Citas\Services\Qr\QrValidado;
use Modulos\Citas\Services\Qr\ValidadorQr;

/**
 * Ventanilla: el paciente presenta el QR (o el código corto) de su cita y recibe su turno.
 * Funciona sin internet: la firma se comprueba con la clave del centro.
 */
class QrController extends Controller
{
    private const PENDIENTE = 'citas.qr_pendiente';

    public function __construct(private readonly ValidadorQr $validador) {}

    public function index(Request $request): View
    {
        $this->authorize('validarQr', Cita::class);

        // Vuelta desde «Registrar paciente» con una cita no sincronizada pendiente.
        $pendiente = $request->session()->get(self::PENDIENTE);
        if ($pendiente && $request->filled('paciente')) {
            return $this->resultado($request, $pendiente['codigo'], $pendiente['documento']);
        }

        return view('citas::qr.index');
    }

    public function validar(Request $request): View
    {
        $this->authorize('validarQr', Cita::class);

        $datos = $request->validate([
            'codigo' => ['required', 'string', 'max:200'],
            'documento' => ['nullable', 'string', 'max:20'],
        ]);

        return $this->resultado($request, $datos['codigo'], $datos['documento'] ?? null);
    }

    public function canjear(Request $request, CanjeadorQr $canjeador): RedirectResponse
    {
        $this->authorize('validarQr', Cita::class);

        $datos = $request->validate([
            'codigo' => ['required', 'string', 'max:200'],
            'documento' => ['nullable', 'string', 'max:20'],
            'paciente_id' => ['nullable', 'uuid'],
            'servicio_id' => ['nullable', 'uuid'],
        ]);

        // Se valida otra vez: nunca se confía en lo que volvió del navegador.
        try {
            $qr = $this->validador->validar($datos['codigo'], $request->user()->centro, $datos['documento'] ?? null);
        } catch (QrRequiereDocumento $e) {
            throw new QrRechazado($e->getMessage());
        }

        if ($qr->sincronizada()) {
            $turno = $canjeador->canjear($qr, $request->user());
        } else {
            $request->validate(['paciente_id' => ['required'], 'servicio_id' => ['required']], [
                'paciente_id.required' => 'Elige o registra al paciente.',
                'servicio_id.required' => 'Elige el servicio de la cita.',
            ]);
            $turno = $canjeador->canjearSinSincronizar(
                $qr,
                $request->user()->centro,
                Paciente::findOrFail($datos['paciente_id']),
                $datos['servicio_id'],
                $request->user(),
            );
        }

        $request->session()->forget(self::PENDIENTE);

        return redirect()->route('citas.ventanilla.emitido', $turno)->with('exito', 'Cita validada: turno '.$turno->numero.'.');
    }

    private function resultado(Request $request, string $codigo, ?string $documento): View
    {
        try {
            $qr = $this->validador->validar($codigo, $request->user()->centro, $documento);
        } catch (QrRequiereDocumento $e) {
            return view('citas::qr.documento', [
                'codigo' => $codigo,
                'datos' => $e->datos,
                'mensaje' => $e->getMessage(),
                'error' => filled($documento),
            ]);
        }

        if ($qr->sincronizada()) {
            $qr->cita->load(['cupo.servicio', 'cupo.consultorio', 'cupo.personal']);
            Auditoria::registrar('ver', $qr->cita->paciente);

            return view('citas::qr.resultado', ['qr' => $qr, 'codigo' => $codigo]);
        }

        // Cita auténtica pero no sincronizada: se guarda para volver después de registrar al paciente.
        $request->session()->put(self::PENDIENTE, ['codigo' => $codigo, 'documento' => $qr->documento]);

        return view('citas::qr.sin-sincronizar', [
            'qr' => $qr,
            'codigo' => $codigo,
            'pacientes' => $this->pacientesConDocumento($qr),
            'pacienteElegido' => $request->query('paciente'),
            'servicios' => CentroServicio::with('servicio')->activos()->where('centro_id', $request->user()->centro_id)
                ->orderBy('prefijo_turno')->get()
                ->mapWithKeys(fn (CentroServicio $cs) => [$cs->servicio_id => "{$cs->prefijo_turno} · {$cs->servicio->nombre}"])->all(),
        ]);
    }

    /**
     * Pacientes locales cuyo documento normalizado es el que firmó la cita.
     */
    private function pacientesConDocumento(QrValidado $qr)
    {
        return Paciente::query()
            ->where(fn ($q) => $q
                ->where(DB::raw("UPPER(CONCAT(COALESCE(ci, ''), ci_complemento))"), $qr->documento)
                ->orWhere(DB::raw("REPLACE(codigo_temporal, '-', '')"), $qr->documento))
            ->get()
            ->filter(fn (Paciente $p) => FirmaQr::documentoDe($p) === $qr->documento)
            ->values();
    }
}
