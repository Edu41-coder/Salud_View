<?php

namespace Modulos\HistoriaClinica\Services;

use App\Enums\Sexo;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modulos\HistoriaClinica\Enums\IndicadorOms;

/**
 * Importa las tablas LMS de los patrones de crecimiento infantil de la OMS. Acepta:
 *
 * - Las «tablas expandidas» oficiales de la OMS (texto separado por tabuladores o CSV) con
 *   columnas Day/Length/Height, L, M, S…: hay que decir el indicador y el sexo.
 * - Un CSV propio con todas juntas: indicador;sexo;x;l;m;s.
 *
 * Reemplaza las filas que ya existan (mismo indicador, sexo y x).
 */
class ImportadorOms
{
    /**
     * @return int Filas importadas
     */
    public function importar(string $ruta, ?IndicadorOms $indicador = null, ?Sexo $sexo = null): int
    {
        $lineas = file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lineas === false || count($lineas) < 2) {
            throw new InvalidArgumentException('El archivo está vacío o no se puede leer.');
        }

        $separador = str_contains($lineas[0], "\t") ? "\t" : (str_contains($lineas[0], ';') ? ';' : ',');
        $columnas = array_map(fn ($c) => strtolower(trim($c, " \u{FEFF}\"")), explode($separador, $lineas[0]));
        $propio = in_array('indicador', $columnas, true);

        if (! $propio && (! $indicador || ! $sexo)) {
            throw new InvalidArgumentException('Para una tabla de la OMS indica el indicador y el sexo (--indicador y --sexo).');
        }

        $posicion = fn (array $nombres) => collect($nombres)->map(fn ($n) => array_search($n, $columnas, true))->first(fn ($p) => $p !== false);
        $px = $propio ? $posicion(['x']) : $posicion(['day', 'length', 'height', 'month']);
        [$pl, $pm, $ps] = [$posicion(['l']), $posicion(['m']), $posicion(['s'])];
        if (in_array(null, [$px, $pl, $pm, $ps], true)) {
            throw new InvalidArgumentException('No se encontraron las columnas de edad o talla, L, M y S.');
        }
        $enMeses = ! $propio && $columnas[$px] === 'month';

        $filas = [];
        foreach (array_slice($lineas, 1) as $n => $linea) {
            $valores = array_map(fn ($v) => trim($v, ' "'), explode($separador, $linea));
            $numero = fn (int $p) => (float) str_replace(',', '.', $valores[$p] ?? '');

            $ind = $propio ? IndicadorOms::tryFrom($valores[$posicion(['indicador'])] ?? '') : $indicador;
            $sx = $propio ? Sexo::tryFrom(strtoupper($valores[$posicion(['sexo'])] ?? '')) : $sexo;
            if (! $ind || ! $sx || ! is_numeric(str_replace(',', '.', $valores[$px] ?? '')) || $numero($pm) <= 0) {
                throw new InvalidArgumentException('Línea '.($n + 2).': datos no válidos.');
            }

            $filas[] = [
                'indicador' => $ind->value,
                'sexo' => $sx->value,
                'x' => $enMeses ? round($numero($px) * 30.4375) : $numero($px),
                'l' => $numero($pl),
                'm' => $numero($pm),
                's' => $numero($ps),
            ];
        }

        DB::transaction(function () use ($filas) {
            foreach (array_chunk($filas, 500) as $lote) {
                DB::table('hcl_oms_referencia')->upsert($lote, ['indicador', 'sexo', 'x'], ['l', 'm', 's']);
            }
        });

        return count($filas);
    }
}
