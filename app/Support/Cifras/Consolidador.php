<?php

namespace App\Support\Cifras;

use App\Models\Centro;
use App\Models\Cifra;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * En el central: suma las cifras de un reporte y un periodo de varios centros.
 */
class Consolidador
{
    /**
     * @param  Collection<int, Centro>  $centros
     * @return array{total: array<string, mixed>, porCentro: array<string, array<string, mixed>>, faltan: Collection<int, Centro>, actualizado: array<string, CarbonInterface>}
     */
    public function consolidar(string $reporte, string $periodo, Collection $centros): array
    {
        $cifras = Cifra::where('reporte', $reporte)
            ->where('periodo', $periodo)
            ->whereIn('centro_id', $centros->pluck('id'))
            ->get()
            ->keyBy('centro_id');

        $total = [];
        foreach ($cifras as $cifra) {
            $total = self::sumar($total, $cifra->datos);
        }

        return [
            'total' => $total,
            'porCentro' => $cifras->map(fn (Cifra $c) => $c->datos)->all(),
            'faltan' => $centros->reject(fn (Centro $c) => $cifras->has($c->id))->values(),
            'actualizado' => $cifras->map(fn (Cifra $c) => $c->generado_en)->all(),
        ];
    }

    /**
     * Suma dos arreglos de cifras: los números se suman; los arreglos, por clave; los textos
     * (nombres, descripciones) se conservan del primero que los tenga.
     *
     * @param  array<array-key, mixed>  $a
     * @param  array<array-key, mixed>  $b
     * @return array<array-key, mixed>
     */
    public static function sumar(array $a, array $b): array
    {
        foreach ($b as $clave => $valor) {
            if (! array_key_exists($clave, $a) || $a[$clave] === null) {
                $a[$clave] = $valor;
            } elseif (is_array($a[$clave]) && is_array($valor)) {
                $a[$clave] = self::sumar($a[$clave], $valor);
            } elseif ((is_int($a[$clave]) || is_float($a[$clave])) && (is_int($valor) || is_float($valor))) {
                $a[$clave] += $valor;
            }
        }

        return $a;
    }
}
