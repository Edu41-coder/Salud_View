<?php

namespace Modulos\HistoriaClinica\Services;

use Illuminate\Support\Facades\DB;
use Modulos\HistoriaClinica\Models\Cie10;
use RuntimeException;

/**
 * Carga el catálogo CIE-10 desde un CSV "codigo;descripcion" (también con coma o tabulador,
 * con o sin encabezado, en UTF-8 o en la codificación de Excel). Agrega y actualiza, nunca
 * borra: las consultas antiguas siguen apuntando a sus códigos.
 */
class ImportadorCie10
{
    public const CATALOGO_BASICO = __DIR__.'/../database/seeders/cie10-basico.csv';

    /**
     * @return array{importados: int, omitidos: int}
     */
    public function importar(string $archivo): array
    {
        $manejador = @fopen($archivo, 'r');
        if ($manejador === false) {
            throw new RuntimeException("No se puede leer el archivo {$archivo}.");
        }

        $importados = $omitidos = 0;
        $lote = [];
        $separador = null;

        try {
            while (($linea = fgets($manejador)) !== false) {
                $linea = $this->aUtf8(rtrim($linea, "\r\n"));
                if (trim($linea) === '') {
                    continue;
                }

                $separador ??= $this->separador($linea);
                $campos = str_getcsv($linea, $separador, '"', '');
                $codigo = Cie10::normalizar(ltrim($campos[0] ?? '', "\u{FEFF}"));
                $descripcion = trim(preg_replace('/\s+/u', ' ', $campos[1] ?? ''));

                if (! preg_match(Cie10::FORMATO, $codigo) || $descripcion === '') {
                    $omitidos++; // encabezado, capítulos ("A00-B99") o filas incompletas

                    continue;
                }

                $lote[$codigo] = ['codigo' => $codigo, 'descripcion' => mb_substr($descripcion, 0, 255)];
                if (count($lote) >= 500) {
                    $importados += $this->guardar($lote);
                    $lote = [];
                }
            }
            $importados += $this->guardar($lote);
        } finally {
            fclose($manejador);
        }

        return ['importados' => $importados, 'omitidos' => $omitidos];
    }

    /**
     * @param  array<string, array{codigo: string, descripcion: string}>  $lote
     */
    private function guardar(array $lote): int
    {
        if ($lote !== []) {
            DB::table('hcl_cie10')->upsert(array_values($lote), ['codigo'], ['descripcion']);
        }

        return count($lote);
    }

    private function separador(string $linea): string
    {
        foreach ([';', "\t", ','] as $separador) {
            if (str_contains($linea, $separador)) {
                return $separador;
            }
        }

        return ';';
    }

    private function aUtf8(string $texto): string
    {
        return mb_check_encoding($texto, 'UTF-8') ? $texto : mb_convert_encoding($texto, 'UTF-8', 'Windows-1252');
    }
}
