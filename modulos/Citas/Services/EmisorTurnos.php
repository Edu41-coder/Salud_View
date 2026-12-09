<?php

namespace Modulos\Citas\Services;

use App\Models\Centro;
use App\Models\CentroServicio;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Modulos\Citas\Enums\CanalCupo;
use Modulos\Citas\Enums\CanalOrigen;
use Modulos\Citas\Enums\EstadoCita;
use Modulos\Citas\Enums\EstadoCupo;
use Modulos\Citas\Enums\EstadoTurno;
use Modulos\Citas\Enums\Prioridad;
use Modulos\Citas\Exceptions\OperacionNoPermitida;
use Modulos\Citas\Models\Cita;
use Modulos\Citas\Models\Cupo;
use Modulos\Citas\Models\Turno;

/**
 * Ventanilla: asigna a un paciente un cupo presencial de hoy y le da su número (A-015).
 */
class EmisorTurnos
{
    private const INTENTOS = 3;

    public function emitir(Paciente $paciente, Centro $centro, string $servicioId, ?Prioridad $prioridad, User $usuario): Turno
    {
        $prefijo = $this->prefijo($centro->id, $servicioId);

        return $this->conReintentos(fn () => DB::transaction(function () use ($paciente, $centro, $servicioId, $prefijo, $prioridad, $usuario) {
            $this->exigirSinTurnoActivo($paciente->id, $centro->id, $servicioId);

            $cupo = $this->cupoDisponible($centro->id, $servicioId, $prioridad)->lockForUpdate()->first();

            if (! $cupo) {
                throw new OperacionNoPermitida('No quedan fichas presenciales para este servicio hoy.');
            }

            $cita = Cita::create([
                'cupo_id' => $cupo->id,
                'paciente_id' => $paciente->id,
                'centro_id' => $centro->id,
                'canal_origen' => CanalOrigen::Ventanilla,
                'estado' => EstadoCita::Presente,
                'prioridad' => $prioridad,
                'creada_por' => $usuario->id,
            ]);

            $cupo->update(['estado' => EstadoCupo::Reservado]);

            return $this->crearTurno($cita, $cupo, $prefijo);
        }));
    }

    /**
     * Prefijo de turno del servicio en el centro (A, B...), o error si no está habilitado.
     */
    public function prefijo(string $centroId, string $servicioId): string
    {
        $prefijo = CentroServicio::where('centro_id', $centroId)
            ->where('servicio_id', $servicioId)
            ->where('activo', true)
            ->value('prefijo_turno');

        if ($prefijo === null) {
            throw new OperacionNoPermitida('Ese servicio no está habilitado en el centro.');
        }

        return $prefijo;
    }

    /**
     * Si dos ventanillas emiten a la vez el mismo número, el índice único lo impide y se reintenta.
     *
     * @template T
     *
     * @param  callable(): T  $operacion
     * @return T
     */
    public function conReintentos(callable $operacion): mixed
    {
        for ($intento = 1; ; $intento++) {
            try {
                return $operacion();
            } catch (UniqueConstraintViolationException $e) {
                if ($intento >= self::INTENTOS) {
                    throw $e;
                }
            }
        }
    }

    public function exigirSinTurnoActivo(string $pacienteId, string $centroId, string $servicioId): void
    {
        $yaTiene = Turno::delDia($centroId)
            ->where('servicio_id', $servicioId)
            ->whereIn('estado', EstadoTurno::activos())
            ->whereHas('cita', fn (Builder $q) => $q->where('paciente_id', $pacienteId))
            ->value('numero');

        if ($yaTiene) {
            throw new OperacionNoPermitida("El paciente ya tiene el turno {$yaTiene} para este servicio hoy.");
        }
    }

    /**
     * Pone en la cola de hoy una cita cuyo paciente ya está en el centro. Llamar dentro
     * de una transacción (y de conReintentos).
     */
    public function crearTurno(Cita $cita, Cupo $cupo, string $prefijo): Turno
    {
        $secuencia = (int) Turno::where('centro_id', $cita->centro_id)
            ->whereDate('fecha', today())
            ->where('prefijo', $prefijo)
            ->lockForUpdate()
            ->max('secuencia') + 1;

        return Turno::create([
            'cita_id' => $cita->id,
            'centro_id' => $cita->centro_id,
            'servicio_id' => $cupo->servicio_id,
            'consultorio_id' => $cupo->consultorio_id,
            'personal_id' => $cupo->personal_id,
            'fecha' => today(),
            'prefijo' => $prefijo,
            'secuencia' => $secuencia,
            'numero' => Turno::formatearNumero($prefijo, $secuencia),
            'nivel_prioridad' => $cita->prioridad?->nivel() ?? 0,
            'estado' => EstadoTurno::EnEspera,
        ]);
    }

    /**
     * Cupos libres de hoy que la ventanilla puede asignar: presenciales (y de prioridad,
     * si corresponde), de horarios que todavía no terminaron. Primero los de prioridad
     * para quien la tiene; después, el más temprano.
     */
    public function cupoDisponible(string $centroId, string $servicioId, ?Prioridad $prioridad = null): Builder
    {
        $canales = $prioridad
            ? [CanalCupo::Prioridad->value, CanalCupo::Presencial->value]
            : [CanalCupo::Presencial->value];

        return Cupo::where('centro_id', $centroId)
            ->where('servicio_id', $servicioId)
            ->whereDate('fecha', today())
            ->where('estado', EstadoCupo::Libre->value)
            ->whereIn('canal', $canales)
            ->whereHas('horario', fn (Builder $q) => $q->where('hora_fin', '>', now()->format('H:i:s')))
            ->orderByRaw("CASE WHEN canal = 'prioridad' THEN 0 ELSE 1 END")
            ->orderBy('hora');
    }

    /**
     * Fichas que quedan hoy por servicio: [servicio_id => ['presencial' => n, 'prioridad' => n]].
     *
     * @return array<string, array{presencial: int, prioridad: int}>
     */
    public function disponibilidad(string $centroId): array
    {
        $disponibles = [];

        Cupo::where('centro_id', $centroId)
            ->whereDate('fecha', today())
            ->where('estado', EstadoCupo::Libre->value)
            ->whereIn('canal', [CanalCupo::Presencial->value, CanalCupo::Prioridad->value])
            ->whereHas('horario', fn (Builder $q) => $q->where('hora_fin', '>', now()->format('H:i:s')))
            ->selectRaw('servicio_id, canal, COUNT(*) AS total')
            ->groupBy('servicio_id', 'canal')
            ->get()
            ->each(function ($fila) use (&$disponibles) {
                $disponibles[$fila->servicio_id] ??= ['presencial' => 0, 'prioridad' => 0];
                $disponibles[$fila->servicio_id][$fila->canal->value] = (int) $fila->total;
            });

        return $disponibles;
    }

    /**
     * Cuántas personas hay antes en la cola del mismo profesional y a qué hora
     * aproximada se atenderá (nunca antes de la hora de su cupo).
     *
     * @return array{adelante: int, hora: string}
     */
    public function estimacion(Turno $turno): array
    {
        $cola = Turno::delDia($turno->centro_id, $turno->fecha->toDateString())
            ->where('personal_id', $turno->personal_id)
            ->whereKeyNot($turno->id);

        $enAtencion = (clone $cola)->whereIn('estado', [EstadoTurno::Llamado, EstadoTurno::EnAtencion])->count();
        $antesEnEspera = (clone $cola)
            ->where('estado', EstadoTurno::EnEspera)
            ->where(fn (Builder $q) => $q
                ->where('nivel_prioridad', '>', $turno->nivel_prioridad)
                ->orWhere(fn (Builder $q) => $q->where('nivel_prioridad', $turno->nivel_prioridad)->where('secuencia', '<', $turno->secuencia)))
            ->count();

        $adelante = $enAtencion + $antesEnEspera;

        $cupo = Cupo::with('horario')->findOrFail(Cita::whereKey($turno->cita_id)->value('cupo_id'));
        $porCola = now()->addMinutes($adelante * $cupo->horario->duracion_min);
        $delCupo = $turno->fecha->copy()->setTimeFromTimeString($cupo->hora);

        return ['adelante' => $adelante, 'hora' => $porCola->max($delCupo)->format('H:i')];
    }

    /**
     * Anula un turno que todavía no fue llamado y devuelve su cupo a la agenda.
     */
    public function cancelar(Turno $turno): void
    {
        if ($turno->estado !== EstadoTurno::EnEspera) {
            throw new OperacionNoPermitida("El turno {$turno->numero} ya fue llamado: no se puede cancelar.");
        }

        DB::transaction(function () use ($turno) {
            $turno->update(['estado' => EstadoTurno::Cancelado]);

            $cita = Cita::findOrFail($turno->cita_id);
            $cita->update(['estado' => EstadoCita::Cancelada, 'cancelada_en' => now()]);

            Cupo::whereKey($cita->cupo_id)->firstOrFail()->update(['estado' => EstadoCupo::Libre]);
        });
    }
}
