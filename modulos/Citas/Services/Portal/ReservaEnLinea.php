<?php

namespace Modulos\Citas\Services\Portal;

use App\Models\Centro;
use App\Models\Paciente;
use App\Notificaciones\Notificador;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Modulos\Citas\Enums\CanalOrigen;
use Modulos\Citas\Enums\EstadoCita;
use Modulos\Citas\Exceptions\ClaveQrNoConfigurada;
use Modulos\Citas\Exceptions\OperacionNoPermitida;
use Modulos\Citas\Models\Cita;
use Modulos\Citas\Models\ClaveQr;
use Modulos\Citas\Models\Cupo;
use Modulos\Citas\Services\ReservadorCitas;

/**
 * Reserva en línea desde el portal del paciente (servidor central, cupos en línea).
 * Se identifica con CI y fecha de nacimiento; quien no está registrado se registra al
 * reservar su primera ficha.
 */
class ReservaEnLinea
{
    public const NO_REGISTRA = 'No pudimos registrarte con esos datos. Revisa tu carnet y tu fecha de nacimiento, o acércate a la ventanilla de tu centro de salud.';

    public function __construct(
        private readonly ReservadorCitas $reservador,
        private readonly Notificador $notificador,
    ) {}

    /**
     * Paciente con ese documento y esa fecha de nacimiento, o null. No distingue «no
     * existe» de «la fecha no coincide», para no revelar quién está registrado.
     */
    public function identificar(string $ci, string $complemento, string $fechaNacimiento): ?Paciente
    {
        $paciente = $this->conDocumento($ci, $complemento);

        return $paciente && $paciente->fecha_nacimiento?->toDateString() === $fechaNacimiento ? $paciente : null;
    }

    public function documentoRegistrado(string $ci, string $complemento): bool
    {
        return $this->conDocumento($ci, $complemento) !== null;
    }

    /**
     * Centros con fichas en línea disponibles (y su clave de QR instalada).
     *
     * @return Collection<int, Centro>
     */
    public function centros(): Collection
    {
        return Centro::activos()
            ->whereIn('id', $this->reservador->libres()->select('centro_id')->distinct())
            ->whereIn('id', ClaveQr::select('centro_id'))
            ->orderBy('municipio')->orderBy('nombre')
            ->get();
    }

    /**
     * Servicios del centro con fichas en línea disponibles: id => nombre.
     *
     * @return array<string, string>
     */
    public function servicios(Centro $centro): array
    {
        return $centro->centroServicios()->activos()->with('servicio')
            ->whereIn('servicio_id', $this->reservador->libres()->where('centro_id', $centro->id)->select('servicio_id')->distinct())
            ->get()
            ->sortBy('servicio.nombre')
            ->mapWithKeys(fn ($cs) => [$cs->servicio_id => $cs->servicio->nombre])
            ->all();
    }

    public function cupoDisponible(string $cupoId): ?Cupo
    {
        return $this->reservador->libres()
            ->with(['centro', 'servicio', 'consultorio', 'personal'])
            ->whereKey($cupoId)
            ->whereIn('centro_id', ClaveQr::select('centro_id'))
            ->first();
    }

    /**
     * Reserva el cupo para el paciente identificado o, si es nuevo, lo registra en el
     * centro elegido en la misma transacción.
     *
     * @param  array<string, mixed>|null  $registro
     */
    public function reservar(?Paciente $paciente, ?array $registro, string $cupoId): Cita
    {
        $cupo = $this->cupoDisponible($cupoId)
            ?? throw new OperacionNoPermitida('Ese horario ya no está disponible. Elige otro.');

        try {
            $cita = DB::transaction(function () use ($paciente, $registro, $cupo) {
                $paciente ??= $this->registrar($registro ?? throw new OperacionNoPermitida(self::NO_REGISTRA), $cupo->centro);
                $this->exigirLimite($paciente);

                return $this->reservador->reservar($paciente, $cupo->centro, $cupo->id, CanalOrigen::Web, null, null);
            });
        } catch (ClaveQrNoConfigurada) {
            throw new OperacionNoPermitida('Este centro todavía no ofrece fichas en línea.');
        }

        $this->notificador->enviar($cita->paciente->celular, $this->aviso($cita));

        return $cita;
    }

    /**
     * Desde el portal solo se cancelan las fichas que se sacaron en línea; las de la
     * ventanilla las maneja el centro.
     */
    public function puedeCancelar(Cita $cita): bool
    {
        return $cita->canal_origen === CanalOrigen::Web
            && in_array($cita->estado, [EstadoCita::Reservada, EstadoCita::Confirmada], true)
            && $cita->cupo->fecha->copy()->setTimeFromTimeString($cita->cupo->hora)->isFuture();
    }

    public function cancelar(Cita $cita): void
    {
        if (! $this->puedeCancelar($cita)) {
            throw new OperacionNoPermitida('Esta ficha no se puede cancelar desde aquí. Comunícate con tu centro de salud.');
        }

        $this->reservador->cancelar($cita);
    }

    /**
     * Fichas del paciente: las próximas y las de los últimos 30 días.
     *
     * @return Collection<int, Cita>
     */
    public function citasDe(Paciente $paciente): Collection
    {
        return Cita::with(['centro', 'cupo.servicio', 'cupo.consultorio'])
            ->where('paciente_id', $paciente->id)
            ->whereHas('cupo', fn (Builder $q) => $q->whereDate('fecha', '>=', today()->subDays(30)))
            ->get()
            ->sortBy(fn (Cita $c) => $c->cupo->fecha->toDateString().' '.$c->cupo->hora)
            ->values();
    }

    /**
     * Texto breve (cabe en un SMS), sin nombre ni documento.
     */
    public function aviso(Cita $cita): string
    {
        $cita->loadMissing(['centro', 'cupo.servicio']);

        return sprintf(
            'Salud View: ficha confirmada en %s, %s, %s %s. Codigo %s. Lleve este codigo y su carnet.',
            $cita->centro->nombre,
            $cita->cupo->servicio->nombre,
            $cita->cupo->fecha->format('d/m'),
            substr($cita->cupo->hora, 0, 5),
            $cita->codigo_corto,
        );
    }

    private function exigirLimite(Paciente $paciente): void
    {
        $maximo = (int) config('citas.en_linea.max_activas');

        $activas = Cita::where('paciente_id', $paciente->id)
            ->whereIn('estado', [EstadoCita::Reservada, EstadoCita::Confirmada])
            ->whereHas('cupo', fn (Builder $q) => $q->whereDate('fecha', '>=', today()))
            ->lockForUpdate()
            ->count();

        if ($activas >= $maximo) {
            throw new OperacionNoPermitida("Ya tienes {$maximo} fichas pendientes. Usa o cancela alguna antes de sacar otra.");
        }
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function registrar(array $datos, Centro $centro): Paciente
    {
        if ($this->documentoRegistrado($datos['ci'], $datos['ci_complemento'])) {
            throw new OperacionNoPermitida(self::NO_REGISTRA);
        }

        try {
            return Paciente::create([
                ...collect($datos)->only([
                    'ci', 'ci_complemento', 'ci_expedido', 'nombres', 'apellido_paterno', 'apellido_materno',
                    'fecha_nacimiento', 'sexo', 'celular', 'idioma',
                ])->all(),
                'sin_documento' => false,
                'centro_registro_id' => $centro->id,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new OperacionNoPermitida(self::NO_REGISTRA);
        }
    }

    private function conDocumento(string $ci, string $complemento): ?Paciente
    {
        return Paciente::where('sin_documento', false)
            ->where('ci', trim($ci))
            ->where('ci_complemento', strtoupper(trim($complemento)))
            ->first();
    }
}
