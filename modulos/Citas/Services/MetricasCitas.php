<?php

namespace Modulos\Citas\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modulos\Citas\Enums\CanalOrigen;
use Modulos\Citas\Enums\EstadoCita;
use Modulos\Citas\Enums\EstadoTurno;
use Modulos\Citas\Models\Encuesta;

/**
 * Indicadores del piloto (Etapa 7) para un centro y un periodo: fichas emitidas,
 * atendidas, inasistencias, tiempo de espera, canales y satisfacción. Sale de los datos
 * que el sistema ya registra; no guarda nada aparte. Solo cuenta, nunca muestra personas.
 *
 * Espera = desde que se emite el turno hasta el primer llamado del consultorio.
 */
class MetricasCitas
{
    /**
     * @return array{dias: list<array<string, mixed>>, total: array<string, mixed>, canales: array<string, int>, servicios: list<array<string, mixed>>, encuestas: array<string, mixed>}
     */
    public function calcular(string $centroId, CarbonInterface $desde, CarbonInterface $hasta): array
    {
        $rango = [$desde->toDateString(), $hasta->toDateString()];

        $turnos = DB::table('cit_turnos')
            ->join('cit_citas', 'cit_citas.id', '=', 'cit_turnos.cita_id')
            ->where('cit_turnos.centro_id', $centroId)
            ->whereBetween('cit_turnos.fecha', $rango)
            ->get(['cit_turnos.fecha', 'cit_turnos.estado', 'cit_turnos.servicio_id', 'cit_turnos.created_at', 'cit_turnos.primer_llamado_en', 'cit_citas.canal_origen'])
            ->map(function (object $t) {
                $t->fecha = substr((string) $t->fecha, 0, 10);
                $t->espera = $t->primer_llamado_en
                    ? max(0, (int) round((strtotime($t->primer_llamado_en) - strtotime($t->created_at)) / 60))
                    : null;

                return $t;
            });

        // Reservas anticipadas (en línea, por teléfono, por promotor): ¿la persona vino?
        $reservas = DB::table('cit_citas')
            ->join('cit_cupos', 'cit_cupos.id', '=', 'cit_citas.cupo_id')
            ->where('cit_citas.centro_id', $centroId)
            ->whereBetween('cit_cupos.fecha', $rango)
            ->where('cit_citas.canal_origen', '!=', CanalOrigen::Ventanilla->value)
            ->where('cit_citas.estado', '!=', EstadoCita::Cancelada->value)
            ->get(['cit_cupos.fecha', 'cit_citas.estado'])
            ->map(function (object $c) {
                $c->fecha = substr((string) $c->fecha, 0, 10);

                return $c;
            });

        $encuestas = Encuesta::where('centro_id', $centroId)->whereBetween('fecha', $rango)->get(['fecha', 'puntaje']);

        $dias = [];
        foreach ($turnos->groupBy('fecha')->keys()->merge($reservas->groupBy('fecha')->keys())->unique()->sort() as $fecha) {
            $dias[] = ['fecha' => $fecha] + $this->resumen(
                $turnos->where('fecha', $fecha),
                $reservas->where('fecha', $fecha),
                $encuestas->filter(fn (Encuesta $e) => $e->fecha->toDateString() === $fecha),
            );
        }

        return [
            'dias' => $dias,
            'total' => $this->resumen($turnos, $reservas, $encuestas),
            'canales' => $turnos->where('estado', '!=', EstadoTurno::Cancelado->value)
                ->countBy(fn (object $t) => CanalOrigen::from($t->canal_origen)->etiqueta())
                ->sortDesc()->all(),
            'servicios' => $this->porServicio($turnos),
            'encuestas' => [
                'respuestas' => $encuestas->count(),
                'por_puntaje' => collect(Encuesta::RESPUESTAS)->map(fn ($texto, $puntaje) => $encuestas->where('puntaje', $puntaje)->count())->all(),
            ],
        ];
    }

    /**
     * @param  Collection<int, object>  $turnos
     * @param  Collection<int, object>  $reservas
     * @param  Collection<int, Encuesta>  $encuestas
     * @return array<string, mixed>
     */
    private function resumen(Collection $turnos, Collection $reservas, Collection $encuestas): array
    {
        $validos = $turnos->where('estado', '!=', EstadoTurno::Cancelado->value);
        $esperas = $validos->pluck('espera')->filter(fn ($m) => $m !== null)->sort()->values();

        // Una reserva de un día que ya pasó y que sigue «reservada» es una inasistencia.
        $vencidas = $reservas->filter(fn (object $c) => $c->fecha < today()->toDateString());
        $inasistencias = $vencidas->whereIn('estado', [EstadoCita::Reservada->value, EstadoCita::Confirmada->value])->count()
            + $vencidas->where('estado', EstadoCita::Ausente->value)->count();

        return [
            'emitidos' => $validos->count(),
            'atendidos' => $validos->where('estado', EstadoTurno::Atendido->value)->count(),
            'ausentes' => $validos->where('estado', EstadoTurno::Ausente->value)->count(),
            'espera_media' => $esperas->isEmpty() ? null : (int) round($esperas->avg()),
            'espera_mediana' => $this->percentil($esperas, 50),
            'espera_p90' => $this->percentil($esperas, 90),
            'reservas' => $reservas->count(),
            'inasistencias' => $inasistencias,
            'tasa_inasistencia' => $vencidas->isEmpty() ? null : round(100 * $inasistencias / $vencidas->count(), 1),
            'encuestas' => $encuestas->count(),
            'satisfechos' => $encuestas->isEmpty() ? null : round(100 * $encuestas->where('puntaje', '>=', 3)->count() / $encuestas->count(), 1),
        ];
    }

    /**
     * @param  Collection<int, object>  $turnos
     * @return list<array<string, mixed>>
     */
    private function porServicio(Collection $turnos): array
    {
        $nombres = DB::table('servicios')->whereIn('id', $turnos->pluck('servicio_id')->unique())->pluck('nombre', 'id');

        return $turnos->where('estado', '!=', EstadoTurno::Cancelado->value)
            ->groupBy('servicio_id')
            ->map(function (Collection $grupo, string $servicioId) use ($nombres) {
                $esperas = $grupo->pluck('espera')->filter(fn ($m) => $m !== null)->sort()->values();

                return [
                    'servicio' => $nombres[$servicioId] ?? '—',
                    'emitidos' => $grupo->count(),
                    'espera_mediana' => $this->percentil($esperas, 50),
                ];
            })
            ->sortBy('servicio')->values()->all();
    }

    /**
     * Percentil por el método del rango más cercano (los valores ya ordenados).
     *
     * @param  Collection<int, int>  $ordenados
     */
    private function percentil(Collection $ordenados, int $p): ?int
    {
        if ($ordenados->isEmpty()) {
            return null;
        }

        return (int) $ordenados[max(0, (int) ceil($p / 100 * $ordenados->count()) - 1)];
    }
}
