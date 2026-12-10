<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Descarga CSV para abrir en Excel con la configuración regional de Bolivia:
 * punto y coma, coma decimal y BOM para que reconozca los acentos.
 */
class Csv
{
    /**
     * @param  iterable<array<int, mixed>>  $filas  La primera fila son los títulos.
     */
    public static function descargar(string $nombre, iterable $filas): StreamedResponse
    {
        return response()->streamDownload(function () use ($filas) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\u{FEFF}");

            foreach ($filas as $fila) {
                fputcsv($salida, array_map(self::valor(...), array_values($fila)), ';');
            }

            fclose($salida);
        }, $nombre, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    private static function valor(mixed $valor): mixed
    {
        if (is_float($valor)) {
            return str_replace('.', ',', (string) $valor);
        }

        // Evita que Excel interprete una celda como fórmula.
        if (is_string($valor) && $valor !== '' && in_array($valor[0], ['=', '+', '-', '@'], true) && ! is_numeric($valor)) {
            return "'".$valor;
        }

        return $valor;
    }
}
