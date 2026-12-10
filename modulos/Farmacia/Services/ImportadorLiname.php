<?php

namespace Modulos\Farmacia\Services;

use Illuminate\Support\Arr;
use Modulos\Farmacia\Models\Medicamento;
use RuntimeException;

/**
 * Carga el catálogo de medicamentos desde un CSV con las columnas
 *   codigo;nombre_generico;concentracion;forma_farmaceutica;unidad
 * (también con coma o tabulador, con o sin encabezado, en UTF-8 o en la codificación de
 * Excel). Agrega y actualiza, nunca borra: los lotes y recetas siguen apuntando a sus filas.
 */
class ImportadorLiname
{
    public const CATALOGO_BASICO = __DIR__.'/../database/seeders/medicamentos-basico.csv';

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
        $separador = null;

        try {
            while (($linea = fgets($manejador)) !== false) {
                $linea = rtrim($linea, "\r\n");
                $linea = mb_check_encoding($linea, 'UTF-8') ? $linea : mb_convert_encoding($linea, 'UTF-8', 'Windows-1252');
                if (trim($linea) === '') {
                    continue;
                }

                $separador ??= str_contains($linea, ';') ? ';' : (str_contains($linea, "\t") ? "\t" : ',');
                $campos = array_map(fn ($c) => trim(preg_replace('/\s+/u', ' ', (string) $c)), str_getcsv($linea, $separador, '"', ''));
                [$codigo, $nombre, $concentracion, $forma, $unidad] = array_pad($campos, 5, '');
                $codigo = strtoupper(ltrim($codigo, "\u{FEFF}"));

                if ($nombre === '' || in_array(mb_strtolower($nombre), ['nombre', 'nombre_generico', 'nombre genérico'], true)) {
                    $omitidos++;

                    continue;
                }

                $datos = [
                    'codigo_liname' => $codigo !== '' ? mb_substr($codigo, 0, 20) : null,
                    'nombre_generico' => mb_substr($nombre, 0, 120),
                    'concentracion' => mb_substr($concentracion, 0, 60),
                    'forma_farmaceutica' => mb_substr($forma, 0, 60),
                    'unidad' => mb_substr($unidad !== '' ? $unidad : 'unidad', 0, 30),
                ];

                $medicamento = ($datos['codigo_liname'] ? Medicamento::where('codigo_liname', $datos['codigo_liname'])->first() : null)
                    ?? Medicamento::where(['nombre_generico' => $datos['nombre_generico'], 'concentracion' => $datos['concentracion'], 'forma_farmaceutica' => $datos['forma_farmaceutica']])->first()
                    ?? new Medicamento(['activo' => true]);

                // Una fila sin código no le quita el código a un medicamento que ya lo tiene.
                $medicamento->fill($datos['codigo_liname'] === null ? Arr::except($datos, 'codigo_liname') : $datos)->save();
                $importados++;
            }
        } finally {
            fclose($manejador);
        }

        return ['importados' => $importados, 'omitidos' => $omitidos];
    }
}
