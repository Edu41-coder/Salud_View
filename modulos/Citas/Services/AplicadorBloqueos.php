<?php

namespace Modulos\Citas\Services;

use App\Models\Centro;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Modulos\Citas\Enums\EstadoCupo;
use Modulos\Citas\Models\Bloqueo;
use Modulos\Citas\Models\Cupo;
use Modulos\Citas\Models\Feriado;

/**
 * Recalcula qué cupos quedan bloqueados por feriados o ausencias del personal.
 * Es idempotente: se puede ejecutar cuantas veces se quiera sobre un rango de fechas.
 * Los cupos reservados no se tocan.
 */
class AplicadorBloqueos
{
    /**
     * @return array{bloqueados: int, liberados: int}
     */
    public function aplicar(Centro $centro, CarbonInterface $desde, CarbonInterface $hasta): array
    {
        $desde = CarbonImmutable::parse($desde)->startOfDay();
        $hasta = CarbonImmutable::parse($hasta)->endOfDay();

        $feriados = Feriado::paraDepartamento($centro->departamento)
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->pluck('fecha')
            ->map(fn ($fecha) => $fecha->toDateString())
            ->flip();

        $bloqueos = Bloqueo::where('centro_id', $centro->id)
            ->where('desde', '<=', $hasta)
            ->where('hasta', '>', $desde)
            ->get(['personal_id', 'desde', 'hasta'])
            ->groupBy('personal_id');

        $aBloquear = [];
        $aLiberar = [];

        Cupo::where('centro_id', $centro->id)
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->whereIn('estado', [EstadoCupo::Libre->value, EstadoCupo::Bloqueado->value])
            ->select(['id', 'personal_id', 'fecha', 'hora', 'estado'])
            ->orderBy('id')
            ->chunk(1000, function ($cupos) use ($feriados, $bloqueos, &$aBloquear, &$aLiberar) {
                foreach ($cupos as $cupo) {
                    $fecha = $cupo->fecha->toDateString();
                    $inicio = CarbonImmutable::parse("{$fecha} {$cupo->hora}");

                    $bloqueado = isset($feriados[$fecha])
                        || ($bloqueos[$cupo->personal_id] ?? collect())->contains(
                            fn (Bloqueo $b) => $inicio->gte($b->desde) && $inicio->lt($b->hasta)
                        );

                    if ($bloqueado && $cupo->estado === EstadoCupo::Libre) {
                        $aBloquear[] = $cupo->id;
                    } elseif (! $bloqueado && $cupo->estado === EstadoCupo::Bloqueado) {
                        $aLiberar[] = $cupo->id;
                    }
                }
            });

        $this->cambiarEstado($aBloquear, EstadoCupo::Bloqueado);
        $this->cambiarEstado($aLiberar, EstadoCupo::Libre);

        return ['bloqueados' => count($aBloquear), 'liberados' => count($aLiberar)];
    }

    /**
     * @param  list<string>  $ids
     */
    private function cambiarEstado(array $ids, EstadoCupo $estado): void
    {
        foreach (array_chunk($ids, 500) as $lote) {
            // Actualización masiva: se marca a mano como pendiente de sincronizar.
            Cupo::whereIn('id', $lote)->update([
                'estado' => $estado->value,
                'sincronizado_en' => null,
                'updated_at' => now(),
            ]);
        }
    }
}
