<?php

namespace Modulos\Farmacia\Services;

use App\Support\Periodo;
use Illuminate\Support\Facades\DB;
use Modulos\Farmacia\Enums\EstadoReceta;
use Modulos\Farmacia\Enums\OrigenReceta;
use Modulos\Farmacia\Enums\TipoMovimiento;
use Modulos\Farmacia\Models\Medicamento;

/**
 * Movimiento de medicamentos de un periodo (Etapa 10), sacado del kárdex: saldo inicial,
 * ingresos, entregas, ajustes, bajas y saldo final de cada medicamento, con el consumo
 * promedio mensual (CPM) y los meses de existencia que cubre el saldo.
 *
 * También resume las recetas del periodo y lo que no se pudo entregar (demanda
 * insatisfecha), para justificar los pedidos. Solo cifras, sin pacientes.
 */
class ReporteMovimiento
{
    /** Días de un mes promedio, para el consumo promedio mensual. */
    private const DIAS_MES = 30.4;

    /**
     * @return array{medicamentos: list<array<string, mixed>>, recetas: array<string, mixed>, insatisfecha: list<array{medicamento: string, no_entregado: int, pendiente: int}>}
     */
    public function calcular(string $centroId, Periodo $periodo): array
    {
        return [
            'medicamentos' => $this->movimientos($centroId, $periodo),
            'recetas' => $this->recetas($centroId, $periodo),
            'insatisfecha' => $this->insatisfecha($centroId, $periodo),
        ];
    }

    /**
     * Cifras sumables entre centros para el consolidado municipal (Etapa 11): los
     * medicamentos por código LINAME (o por nombre, si no lo tienen), sin el CPM ni los
     * meses de existencia, que se recalculan después de sumar.
     *
     * @return array<string, mixed>
     */
    public function cifras(string $centroId, Periodo $periodo): array
    {
        $datos = $this->calcular($centroId, $periodo);

        return [
            'medicamentos' => collect($datos['medicamentos'])
                ->mapWithKeys(fn (array $m) => [($m['codigo'] ?: $m['medicamento']) => array_diff_key($m, ['cpm' => true, 'meses_existencia' => true])])
                ->all(),
            'recetas' => $datos['recetas'],
            'insatisfecha' => collect($datos['insatisfecha'])->mapWithKeys(fn (array $i) => [$i['medicamento'] => array_diff_key($i, ['medicamento' => true])])->all(),
        ];
    }

    /**
     * Consumo promedio mensual y meses de existencia de una fila con entregas y saldo final.
     *
     * @param  array{entregas: int, final: int}  $fila
     * @return array{cpm: float, meses_existencia: ?float}
     */
    public static function indicadores(array $fila, int $dias): array
    {
        $cpm = round($fila['entregas'] / max(1.0, $dias / self::DIAS_MES), 1);

        return ['cpm' => $cpm, 'meses_existencia' => $cpm > 0 ? round($fila['final'] / $cpm, 1) : null];
    }

    /** @return list<array<string, mixed>> */
    private function movimientos(string $centroId, Periodo $periodo): array
    {
        [$desde, $hasta] = $periodo->rango();
        $columnas = ['medicamento_id', 'SUM(CASE WHEN created_at < ? THEN cantidad ELSE 0 END) AS inicial'];
        $valores = [$desde];
        foreach (TipoMovimiento::cases() as $tipo) {
            $columnas[] = "SUM(CASE WHEN created_at >= ? AND tipo = ? THEN cantidad ELSE 0 END) AS {$tipo->value}";
            array_push($valores, $desde, $tipo->value);
        }

        $sumas = DB::table('far_movimientos')
            ->selectRaw(implode(', ', $columnas), $valores)
            ->where('centro_id', $centroId)
            ->where('created_at', '<=', $hasta)
            ->groupBy('medicamento_id')
            ->get()
            ->keyBy('medicamento_id');

        return Medicamento::whereIn('id', $sumas->keys())->get()
            ->map(function (Medicamento $m) use ($sumas, $periodo) {
                $s = $sumas[$m->id];
                $entregas = -(int) $s->dispensacion;
                $final = (int) $s->inicial + (int) $s->ingreso + (int) $s->dispensacion + (int) $s->ajuste + (int) $s->baja;

                return [
                    'codigo' => $m->codigo_liname,
                    'medicamento' => $m->nombre,
                    'unidad' => $m->unidad,
                    'inicial' => (int) $s->inicial,
                    'ingresos' => (int) $s->ingreso,
                    'entregas' => $entregas,
                    'ajustes' => (int) $s->ajuste,
                    'bajas' => -(int) $s->baja,
                    'final' => $final,
                    ...self::indicadores(['entregas' => $entregas, 'final' => $final], $periodo->dias()),
                ];
            })
            ->reject(fn (array $f) => $f['inicial'] === 0 && $f['final'] === 0 && $f['ingresos'] === 0 && $f['entregas'] === 0 && $f['bajas'] === 0)
            ->sortBy('medicamento', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()->all();
    }

    /** @return array{total: int, estados: array<string, int>, origenes: array<string, int>} */
    private function recetas(string $centroId, Periodo $periodo): array
    {
        $recetas = DB::table('far_recetas')
            ->where('centro_id', $centroId)
            ->whereBetween('emitida_en', $periodo->rango())
            ->get(['estado', 'origen']);

        return [
            'total' => $recetas->count(),
            'estados' => collect(EstadoReceta::cases())->mapWithKeys(fn (EstadoReceta $e) => [$e->etiqueta() => $recetas->where('estado', $e->value)->count()])->all(),
            'origenes' => collect(OrigenReceta::cases())->mapWithKeys(fn (OrigenReceta $o) => [$o->etiqueta() => $recetas->where('origen', $o->value)->count()])->all(),
        ];
    }

    /**
     * Lo recetado que no se entregó: en recetas cerradas sin completar (no entregado) o
     * todavía abiertas (pendiente).
     *
     * @return list<array{medicamento: string, no_entregado: int, pendiente: int}>
     */
    private function insatisfecha(string $centroId, Periodo $periodo): array
    {
        $abiertas = [EstadoReceta::Pendiente->value, EstadoReceta::Parcial->value];

        return DB::table('far_receta_items')
            ->join('far_recetas', 'far_recetas.id', '=', 'far_receta_items.receta_id')
            ->leftJoin('far_medicamentos', 'far_medicamentos.id', '=', 'far_receta_items.medicamento_id')
            ->where('far_recetas.centro_id', $centroId)
            ->whereBetween('far_recetas.emitida_en', $periodo->rango())
            ->whereIn('far_recetas.estado', [...$abiertas, EstadoReceta::Cerrada->value])
            ->whereNotNull('far_receta_items.cantidad_prescrita')
            ->whereColumn('far_receta_items.cantidad_entregada', '<', 'far_receta_items.cantidad_prescrita')
            ->get([
                'far_recetas.estado', 'far_receta_items.medicamento_texto', 'far_receta_items.cantidad_prescrita', 'far_receta_items.cantidad_entregada',
                'far_medicamentos.nombre_generico', 'far_medicamentos.concentracion', 'far_medicamentos.forma_farmaceutica',
            ])
            ->groupBy(fn (object $i) => $i->nombre_generico !== null
                ? trim(preg_replace('/\s+/', ' ', "{$i->nombre_generico} {$i->concentracion} {$i->forma_farmaceutica}"))
                : $i->medicamento_texto.' (fuera del catálogo)')
            ->map(fn ($items, string $nombre) => [
                'medicamento' => $nombre,
                'no_entregado' => $items->where('estado', EstadoReceta::Cerrada->value)->sum(fn (object $i) => $i->cantidad_prescrita - $i->cantidad_entregada),
                'pendiente' => $items->whereIn('estado', $abiertas)->sum(fn (object $i) => $i->cantidad_prescrita - $i->cantidad_entregada),
            ])
            ->sortByDesc(fn (array $f) => $f['no_entregado'] + $f['pendiente'])
            ->values()->all();
    }
}
