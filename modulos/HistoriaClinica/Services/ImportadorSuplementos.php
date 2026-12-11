<?php

namespace Modulos\HistoriaClinica\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modulos\HistoriaClinica\Models\EsquemaSuplemento;

/**
 * Carga el esquema de suplementos del menor de 5 años desde un CSV con las columnas
 * suplemento;nombre;dosis;etiqueta;cantidad;edad_dias;edad_maxima_dias (con encabezado).
 *
 * El archivo que viene con el sistema (suplementos-referencia.csv) es **de referencia**:
 * hay que revisarlo con el programa de nutrición del SEDES y reemplazarlo por el vigente.
 * Agrega y actualiza; las filas que ya no están se borran del esquema, pero las entregas
 * registradas a los niños no se tocan.
 */
class ImportadorSuplementos
{
    public const REFERENCIA = __DIR__.'/../database/seeders/suplementos-referencia.csv';

    /** @return int Filas del esquema cargadas */
    public function importar(string $ruta = self::REFERENCIA): int
    {
        $lineas = @file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (! $lineas || count($lineas) < 2) {
            throw new InvalidArgumentException('El archivo está vacío o no se puede leer.');
        }

        $filas = [];
        foreach (array_slice($lineas, 1) as $n => $linea) {
            [$suplemento, $nombre, $dosis, $etiqueta, $cantidad, $edad, $maxima] = array_pad(
                array_map('trim', str_getcsv(ltrim($linea, "\u{FEFF}"), ';')), 7, '');

            if (! preg_match('/^[A-Z0-9_-]{1,20}$/', strtoupper($suplemento)) || $nombre === '' || ! ctype_digit($dosis)
                || $etiqueta === '' || ! ctype_digit($edad) || ($maxima !== '' && (! ctype_digit($maxima) || (int) $maxima < (int) $edad))) {
                throw new InvalidArgumentException('Línea '.($n + 2).': datos no válidos.');
            }

            $filas[] = [
                'suplemento' => strtoupper($suplemento), 'nombre' => mb_substr($nombre, 0, 80), 'dosis' => (int) $dosis,
                'etiqueta' => mb_substr($etiqueta, 0, 40), 'cantidad' => $cantidad === '' ? null : mb_substr($cantidad, 0, 120),
                'edad_dias' => (int) $edad, 'edad_maxima_dias' => $maxima === '' ? null : (int) $maxima, 'orden' => $n + 1,
            ];
        }

        DB::transaction(function () use ($filas) {
            foreach ($filas as $fila) {
                EsquemaSuplemento::updateOrCreate(['suplemento' => $fila['suplemento'], 'dosis' => $fila['dosis']], $fila);
            }
            $claves = array_map(fn ($f) => $f['suplemento'].'|'.$f['dosis'], $filas);
            EsquemaSuplemento::all()->reject(fn (EsquemaSuplemento $e) => in_array($e->suplemento.'|'.$e->dosis, $claves, true))->each->delete();
        });

        return count($filas);
    }
}
