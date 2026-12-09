<?php

namespace Modulos\Citas\Http\Controllers;

use App\Enums\Departamento;
use App\Enums\Idioma;
use App\Enums\Sexo;
use App\Http\Controllers\Controller;
use App\Models\Centro;
use App\Support\Captcha;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Modulos\Citas\Http\Requests\IdentificarPacienteRequest;
use Modulos\Citas\Http\Requests\RegistroPortalRequest;
use Modulos\Citas\Models\Cita;
use Modulos\Citas\Services\Portal\ReservaEnLinea;
use Modulos\Citas\Services\Portal\SesionPortal;
use Modulos\Citas\Services\Qr\FirmaQr;
use Modulos\Citas\Services\Qr\ImagenQr;
use Modulos\Citas\Services\ReservadorCitas;

/**
 * Portal público del paciente (servidor central): sacar una ficha en línea, ver sus
 * fichas, descargarlas y cancelarlas. Pensado para el celular.
 */
class PortalController extends Controller
{
    /** Intentos fallidos con un mismo carnet antes de bloquearlo un rato. */
    private const INTENTOS_POR_CARNET = 5;

    private const MINUTOS_BLOQUEO = 15;

    public function __construct(
        private readonly SesionPortal $sesion,
        private readonly ReservaEnLinea $reservas,
    ) {}

    public function inicio(Captcha $captcha): View|RedirectResponse
    {
        if ($this->sesion->activa()) {
            return redirect()->route('citas.portal.citas');
        }

        return view('citas::portal.inicio', ['pregunta' => $captcha->nueva('portal')]);
    }

    public function identificar(IdentificarPacienteRequest $request, Captcha $captcha): RedirectResponse
    {
        $datos = $request->validated();

        if (! $captcha->verificar('portal', $datos['captcha'])) {
            return back()->withErrors(['captcha' => 'La respuesta no es correcta. Responde la nueva pregunta.'])
                ->withInput($request->except('captcha'));
        }

        // El límite va por carnet (además del límite por conexión), así no se puede probar
        // fecha tras fecha. La llave es un HMAC: el CI no queda escrito en la caché.
        $llave = 'portal-ci:'.hash_hmac('sha256', $datos['ci'].'|'.$datos['ci_complemento'], (string) config('app.key'));

        if (RateLimiter::tooManyAttempts($llave, self::INTENTOS_POR_CARNET)) {
            $minutos = (int) ceil(RateLimiter::availableIn($llave) / 60);

            return back()->withErrors(['ci' => "Demasiados intentos con este carnet. Intenta de nuevo en {$minutos} minutos."])
                ->withInput($request->except('captcha'));
        }

        $paciente = $this->reservas->identificar($datos['ci'], (string) $datos['ci_complemento'], $datos['fecha_nacimiento']);

        if ($paciente) {
            RateLimiter::clear($llave);
            $this->sesion->identificar($paciente);

            return redirect()->route('citas.portal.citas');
        }

        RateLimiter::hit($llave, self::MINUTOS_BLOQUEO * 60);
        $this->sesion->guardarRegistro([
            'ci' => $datos['ci'],
            'ci_complemento' => (string) $datos['ci_complemento'],
            'fecha_nacimiento' => $datos['fecha_nacimiento'],
        ]);

        return redirect()->route('citas.portal.registro');
    }

    public function registro(): View|RedirectResponse
    {
        $registro = $this->sesion->registro();

        if (! $registro) {
            return redirect()->route('citas.portal.inicio');
        }

        return view('citas::portal.registro', [
            'finCarnet' => substr($registro['ci'], -3),
            'departamentos' => Departamento::opciones(),
            'sexos' => Sexo::opciones(),
            'idiomas' => Idioma::opciones(),
        ]);
    }

    public function registrar(RegistroPortalRequest $request): RedirectResponse
    {
        $registro = $this->sesion->registro();

        if (! $registro) {
            return redirect()->route('citas.portal.inicio');
        }

        if ($this->reservas->documentoRegistrado($registro['ci'], $registro['ci_complemento'])) {
            $this->sesion->cerrar();

            return redirect()->route('citas.portal.inicio')->withErrors(['ci' => ReservaEnLinea::NO_REGISTRA]);
        }

        $this->sesion->guardarRegistro([...$registro, ...collect($request->validated())->except('acepto')->all()]);

        return redirect()->route('citas.portal.reservar');
    }

    /**
     * Elegir centro → servicio → horario, en una sola página que avanza con la URL.
     */
    public function reservar(Request $request, ReservadorCitas $reservador): View
    {
        $centros = $this->reservas->centros();
        $centro = $centros->firstWhere('id', $request->query('centro'));
        $servicios = $centro ? $this->reservas->servicios($centro) : [];
        $servicioId = array_key_exists((string) $request->query('servicio'), $servicios) ? $request->query('servicio') : null;

        return view('citas::portal.reservar', [
            'centros' => $centros->groupBy(fn (Centro $c) => $c->municipio ?: 'Otros'),
            'centro' => $centro,
            'servicios' => $servicios,
            'servicioId' => $servicioId,
            'cupos' => $servicioId
                ? $reservador->cuposLibres($centro->id, $servicioId)
                    ->groupBy(fn ($c) => $c->fecha->toDateString())
                : collect(),
        ]);
    }

    public function confirmar(Request $request): View|RedirectResponse
    {
        $cupo = $this->reservas->cupoDisponible((string) $request->query('cupo'));

        if (! $cupo) {
            return redirect()->route('citas.portal.reservar')->withErrors(['turno' => 'Ese horario ya no está disponible. Elige otro.']);
        }

        return view('citas::portal.confirmar', ['cupo' => $cupo]);
    }

    public function guardar(Request $request): RedirectResponse
    {
        $datos = $request->validate(['cupo_id' => ['required', 'uuid']]);

        $cita = $this->reservas->reservar($this->sesion->paciente(), $this->sesion->registro(), $datos['cupo_id']);

        // Quien se registró recién queda identificado con su nuevo registro.
        $this->sesion->identificar($cita->paciente);

        return redirect()->route('citas.portal.comprobante', $cita)
            ->with('exito', '¡Listo! Tu ficha está reservada. Guarda este comprobante.');
    }

    public function citas(): View
    {
        $paciente = $this->sesion->paciente();

        return view('citas::portal.citas', [
            'nombre' => $paciente?->nombres ?? $this->sesion->registro()['nombres'] ?? '',
            'citas' => $paciente ? $this->reservas->citasDe($paciente) : collect(),
            'reservas' => $this->reservas,
        ]);
    }

    public function comprobante(Cita $cita, FirmaQr $firma, ImagenQr $imagen): View
    {
        $this->exigirPropia($cita);

        return view('citas::portal.comprobante', [
            'cita' => $cita,
            'svg' => $imagen->svg($firma->paraCita($cita)->texto()),
            'archivo' => 'ficha-'.$cita->cupo->fecha->toDateString().'-'.str_replace(':', '', substr($cita->cupo->hora, 0, 5)).'.png',
        ]);
    }

    /**
     * El comprobante como imagen SVG; el navegador lo convierte en PNG para guardarlo.
     */
    public function imagen(Cita $cita, FirmaQr $firma, ImagenQr $imagen): Response
    {
        $this->exigirPropia($cita);

        return response()
            ->view('citas::portal.imagen', [
                'cita' => $cita,
                'qr' => $imagen->svg($firma->paraCita($cita)->texto(), ['x' => 110, 'y' => 290, 'width' => 380, 'height' => 380]),
            ])
            ->header('Content-Type', 'image/svg+xml; charset=utf-8')
            ->header('Cache-Control', 'no-store, private');
    }

    public function cancelar(Cita $cita): RedirectResponse
    {
        $this->exigirPropia($cita);

        $this->reservas->cancelar($cita);

        return redirect()->route('citas.portal.citas')->with('exito', 'Ficha cancelada. El horario quedó libre para otra persona.');
    }

    public function salir(): RedirectResponse
    {
        $this->sesion->cerrar();

        return redirect()->route('citas.portal.inicio')->with('aviso', 'Saliste del portal.');
    }

    /**
     * Una ficha ajena responde igual que una que no existe.
     */
    private function exigirPropia(Cita $cita): void
    {
        abort_unless($cita->paciente_id === $this->sesion->pacienteId(), 404);

        $cita->load(['paciente', 'centro', 'cupo.servicio', 'cupo.consultorio', 'cupo.personal']);
    }
}
