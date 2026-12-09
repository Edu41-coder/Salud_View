<?php

namespace Modulos\Citas\Services;

use App\Models\Centro;
use App\Support\Salud;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Modulos\Citas\Enums\EstadoCupo;
use Modulos\Citas\Models\Cupo;
use Modulos\Citas\Models\Horario;

/**
 * Convierte los horarios semanales en cupos reservables para los próximos días.
 * Es idempotente: volver a ejecutarlo no duplica cupos (ids deterministas + índice único).
 */
class GeneradorCupos
{
    public function __construct(
        private readonly RepartoCanales $reparto,
        private readonly AplicadorBloqueos $bloqueos,
        private readonly LiberadorCupos $liberador,
    ) {}

    /**
     * @return int Cupos nuevos creados.
     */
    public function generar(Centro $centro, ?CarbonInterface $desde = null, ?int $dias = null, ?Horario $soloHorario = null): int
    {
        $desde = CarbonImmutable::parse($desde ?? today())->startOfDay();
        $hasta = $desde->addDays(($dias ?? (int) config('citas.dias_agenda')) - 1);

        $horarios = $soloHorario
            ? collect([$soloHorario])
            : Horario::where('centro_id', $centro->id)
                ->vigentesEntre($desde->toDateString(), $hasta->toDateString())
                ->get();

        $filas = $this->filas($horarios, $desde, $hasta);

        $creados = 0;
        foreach (array_chunk($filas, 500) as $lote) {
            $creados += Cupo::query()->insertOrIgnore($lote);
        }

        // Feriados, ausencias y cupos en línea que ya pasaron la hora de corte.
        $this->bloqueos->aplicar($centro, $desde, $hasta);
        $this->liberador->liberar();

        return $creados;
    }

    /**
     * Vuelve a generar los cupos futuros de un horario editado. Los reservados se conservan.
     */
    public function regenerarHorario(Horario $horario): int
    {
        $this->eliminarFuturosNoReservados($horario);

        $centro = Centro::findOrFail($horario->centro_id);

        return $horario->trashed() ? 0 : $this->generar($centro, today(), null, $horario);
    }

    public function eliminarFuturosNoReservados(Horario $horario): int
    {
        return Cupo::where('horario_id', $horario->id)
            ->where('fecha', '>=', today()->toDateString())
            ->where('estado', '!=', EstadoCupo::Reservado->value)
            // Un cupo libre puede tener citas canceladas que lo referencian: esos se conservan.
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('cit_citas')->whereColumn('cit_citas.cupo_id', 'cit_cupos.id'))
            ->delete();
    }

    /**
     * @param  Collection<int, Horario>  $horarios
     * @return list<array<string, mixed>>
     */
    private function filas(Collection $horarios, CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        $ahora = now();
        $origen = Salud::centro() ?? Salud::MODO_CENTRAL;
        $filas = [];

        foreach (CarbonPeriod::create($desde, $hasta) as $dia) {
            $fecha = $dia->toDateString();

            foreach ($horarios as $horario) {
                if (! $this->aplicaEnFecha($horario, $dia)) {
                    continue;
                }

                $canales = $this->reparto->distribuir([
                    'online' => $horario->cupos_online,
                    'presencial' => $horario->cupos_presencial,
                    'prioridad' => $horario->cupos_prioridad,
                ]);

                $hora = CarbonImmutable::parse("{$fecha} {$horario->hora_inicio}");

                foreach ($canales as $canal) {
                    $horaTexto = $hora->format('H:i:s');

                    $filas[] = [
                        'id' => Cupo::idPara($horario->id, $fecha, $horaTexto),
                        'horario_id' => $horario->id,
                        'centro_id' => $horario->centro_id,
                        'personal_id' => $horario->personal_id,
                        'servicio_id' => $horario->servicio_id,
                        'consultorio_id' => $horario->consultorio_id,
                        'fecha' => $fecha,
                        'hora' => $horaTexto,
                        'canal' => $canal->value,
                        'estado' => EstadoCupo::Libre->value,
                        'origen' => $origen,
                        'created_at' => $ahora,
                        'updated_at' => $ahora,
                    ];

                    $hora = $hora->addMinutes($horario->duracion_min);
                }
            }
        }

        return $filas;
    }

    private function aplicaEnFecha(Horario $horario, CarbonInterface $dia): bool
    {
        return $dia->dayOfWeekIso === $horario->dia_semana
            && $dia->gte($horario->vigente_desde)
            && ($horario->vigente_hasta === null || $dia->lte($horario->vigente_hasta));
    }
}
