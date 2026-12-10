<?php

namespace Modulos\Farmacia\Console;

use Illuminate\Console\Command;
use Modulos\Farmacia\Services\ImportadorLiname;
use RuntimeException;

class ImportarLiname extends Command
{
    protected $signature = 'salud:liname {archivo? : CSV "codigo;nombre_generico;concentracion;forma_farmaceutica;unidad" (sin archivo: el catálogo básico)}';

    protected $description = 'Carga o actualiza el catálogo de medicamentos de la farmacia (LINAME)';

    public function handle(ImportadorLiname $importador): int
    {
        try {
            $resultado = $importador->importar($this->argument('archivo') ?? ImportadorLiname::CATALOGO_BASICO);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($resultado['importados'] === 0) {
            $this->error('No se encontró ningún medicamento. Formato esperado: codigo;nombre_generico;concentracion;forma_farmaceutica;unidad');

            return self::FAILURE;
        }

        $this->info("Catálogo de medicamentos: {$resultado['importados']} cargados o actualizados.");
        if ($resultado['omitidos'] > 0) {
            $this->line("{$resultado['omitidos']} filas omitidas (encabezado o sin nombre).");
        }

        return self::SUCCESS;
    }
}
