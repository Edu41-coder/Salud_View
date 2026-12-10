<?php

namespace Modulos\Vacunas\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modulos\Vacunas\Models\EsquemaDosis;

/**
 * Carga el esquema de vacunación desde un CSV con las columnas
 * vacuna;nombre;protege;dosis;etiqueta;edad_dias;edad_maxima_dias;sexo
 * (la primera fila es el encabezado). Agrega y actualiza; las dosis que ya no están en el
 * archivo se borran del esquema, pero las dosis aplicadas a los pacientes no se tocan.
 */
class ImportadorEsquema
{
    public const BASICO = __DIR__.'/../database/seeders/esquema-pai.csv';

    /** @return int Filas del esquema cargadas */
    public function importar(string $ruta = self::BASICO): int
    {
        $lineas = @file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (! $lineas || count($lineas) < 2) {
            throw new InvalidArgumentException('El archivo está vacío o no se puede leer.');
        }

        $filas = [];
        foreach (array_slice($lineas, 1) as $n => $linea) {
            $c = array_map('trim', str_getcsv(ltrim($linea, "\u{FEFF}"), ';'));
            $c = array_pad($c, 8, '');
            [$vacuna, $nombre, $protege, $dosis, $etiqueta, $edad, $maxima, $sexo] = $c;

            if (! preg_match('/^[A-Z0-9_-]{1,20}$/', strtoupper($vacuna)) || $nombre === '' || ! ctype_digit($dosis) || $etiqueta === ''
                || ($edad !== '' && ! ctype_digit($edad)) || ($maxima !== '' && ! ctype_digit($maxima)) || ! in_array(strtoupper($sexo), ['', 'F', 'M'], true)) {
                throw new InvalidArgumentException('Línea '.($n + 2).': datos no válidos.');
            }

            $filas[] = [
                'vacuna' => strtoupper($vacuna), 'vacuna_nombre' => $nombre, 'protege' => $protege ?: null, 'dosis' => (int) $dosis,
                'etiqueta' => $etiqueta, 'edad_dias' => $edad === '' ? null : (int) $edad, 'edad_maxima_dias' => $maxima === '' ? null : (int) $maxima,
                'sexo' => $sexo === '' ? null : strtoupper($sexo), 'orden' => $n + 1,
            ];
        }

        DB::transaction(function () use ($filas) {
            foreach ($filas as $fila) {
                EsquemaDosis::updateOrCreate(['vacuna' => $fila['vacuna'], 'dosis' => $fila['dosis']], $fila);
            }
            $claves = array_map(fn ($f) => $f['vacuna'].'|'.$f['dosis'], $filas);
            EsquemaDosis::all()->reject(fn (EsquemaDosis $e) => in_array($e->vacuna.'|'.$e->dosis, $claves, true))->each->delete();
        });

        return count($filas);
    }
}
