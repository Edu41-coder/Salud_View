<?php

namespace Modulos\Citas\Services;

use App\Models\Centro;
use App\Models\Paciente;
use App\Models\User;
use App\Support\Salud;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Modulos\Citas\Enums\CanalCupo;
use Modulos\Citas\Enums\CanalOrigen;
use Modulos\Citas\Enums\EstadoCita;
use Modulos\Citas\Enums\EstadoCupo;
use Modulos\Citas\Enums\Prioridad;
use Modulos\Citas\Exceptions\OperacionNoPermitida;
use Modulos\Citas\Models\Cita;
use Modulos\Citas\Models\Cupo;
use Modulos\Citas\Services\Qr\FirmaQr;

/**
 * Reserva de citas para un día y una hora, con QR y código corto.
 * Cada servidor solo asigna los cupos de sus canales: el local, presenciales y de
 * prioridad (reservas por teléfono o en persona); el central, los cupos en línea (Etapa 6).
 */
class ReservadorCitas
{
    public function __construct(private readonly FirmaQr $firma) {}

    /**
     * Cupos libres que este servidor puede reservar, desde ahora hasta el final de la agenda.
     *
     * @return Collection<int, Cupo>
     */
    public function cuposLibres(string $centroId, string $servicioId, ?Prioridad $prioridad = null): Collection
    {
        return $this->libres($prioridad)
            ->with(['personal', 'consultorio'])
            ->where('centro_id', $centroId)
            ->where('servicio_id', $servicioId)
            ->orderBy('fecha')->orderBy('hora')
            ->get();
    }

    /**
     * Consulta de los cupos libres que este servidor puede asignar, de todos los centros.
     *
     * @return Builder<Cupo>
     */
    public function libres(?Prioridad $prioridad = null): Builder
    {
        // En el central, desde la hora de corte los cupos en línea del día pasan a la ventanilla.
        $hoyCerrado = Salud::esCentral() && app(LiberadorCupos::class)->pasoLaHoraDeCorte(now());

        return Cupo::query()
            ->where('estado', EstadoCupo::Libre->value)
            ->whereIn('canal', $this->canales($prioridad))
            ->whereDate('fecha', '<=', today()->addDays((int) config('citas.dias_agenda')))
            ->where(fn (Builder $q) => $q
                ->whereDate('fecha', '>', today())
                ->when(! $hoyCerrado, fn (Builder $q) => $q->orWhere(fn (Builder $q) => $q
                    ->whereDate('fecha', today())
                    ->where('hora', '>', now()->format('H:i:s')))));
    }

    public function reservar(Paciente $paciente, Centro $centro, string $cupoId, CanalOrigen $canal, ?Prioridad $prioridad, ?User $usuario): Cita
    {
        return DB::transaction(function () use ($paciente, $centro, $cupoId, $canal, $prioridad, $usuario) {
            $cupo = Cupo::where('centro_id', $centro->id)->whereKey($cupoId)->lockForUpdate()->first();

            if (! $cupo || $cupo->estado !== EstadoCupo::Libre || ! in_array($cupo->canal->value, $this->canales($prioridad), true)) {
                throw new OperacionNoPermitida('Ese horario ya no está disponible. Elige otro.');
            }

            if ($cupo->fecha->copy()->setTimeFromTimeString($cupo->hora)->isPast()) {
                throw new OperacionNoPermitida('Esa hora ya pasó.');
            }

            if (Salud::esCentral() && $cupo->fecha->isToday() && app(LiberadorCupos::class)->pasoLaHoraDeCorte(now())) {
                throw new OperacionNoPermitida('Las fichas en línea de hoy ya se cerraron. Elige otro día.');
            }

            $yaTiene = Cita::where('paciente_id', $paciente->id)
                ->whereIn('estado', [EstadoCita::Reservada, EstadoCita::Confirmada])
                ->whereHas('cupo', fn (Builder $q) => $q->where('servicio_id', $cupo->servicio_id)->whereDate('fecha', $cupo->fecha))
                ->exists();

            if ($yaTiene) {
                throw new OperacionNoPermitida('El paciente ya tiene una cita de este servicio ese día.');
            }

            $cita = new Cita([
                'cupo_id' => $cupo->id,
                'paciente_id' => $paciente->id,
                'centro_id' => $centro->id,
                'canal_origen' => $canal,
                'estado' => EstadoCita::Reservada,
                'prioridad' => $prioridad,
                'creada_por' => $usuario?->id,
            ]);
            // El código corto depende del id: se calcula antes de guardar, en una sola escritura.
            $cita->id = $cita->newUniqueId();
            $cita->setRelations(['cupo' => $cupo, 'centro' => $centro, 'paciente' => $paciente]);
            $cita->codigo_corto = $this->firma->codigoCortoPara($cita);
            $cita->save();
            $cupo->update(['estado' => EstadoCupo::Reservado]);

            return $cita;
        });
    }

    /**
     * Anula una reserva que todavía no se usó y devuelve el cupo a la agenda.
     */
    public function cancelar(Cita $cita): void
    {
        if (! in_array($cita->estado, [EstadoCita::Reservada, EstadoCita::Confirmada], true)) {
            throw new OperacionNoPermitida('Solo se puede cancelar una cita que todavía no se usó.');
        }

        DB::transaction(function () use ($cita) {
            $cita->update(['estado' => EstadoCita::Cancelada, 'cancelada_en' => now()]);
            Cupo::whereKey($cita->cupo_id)->firstOrFail()->update(['estado' => EstadoCupo::Libre]);
        });
    }

    /**
     * @return list<string>
     */
    private function canales(?Prioridad $prioridad): array
    {
        if (Salud::esCentral()) {
            return [CanalCupo::Online->value];
        }

        return $prioridad
            ? [CanalCupo::Prioridad->value, CanalCupo::Presencial->value]
            : [CanalCupo::Presencial->value];
    }
}
