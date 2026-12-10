<?php

namespace Modulos\HistoriaClinica\Console;

use Illuminate\Console\Command;
use Modulos\HistoriaClinica\Services\ImportadorCie10;
use RuntimeException;

class ImportarCie10 extends Command
{
    protected $signature = 'salud:cie10 {archivo? : CSV "codigo;descripcion" con el catálogo oficial (sin archivo: el catálogo básico)}';

    protected $description = 'Carga o actualiza el catálogo CIE-10 de la historia clínica';

    public function handle(ImportadorCie10 $importador): int
    {
        $archivo = $this->argument('archivo') ?? ImportadorCie10::CATALOGO_BASICO;

        try {
            $resultado = $importador->importar($archivo);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($resultado['importados'] === 0) {
            $this->error('No se encontró ningún código válido. Formato esperado: J06.9;Infección aguda de las vías respiratorias superiores');

            return self::FAILURE;
        }

        $this->info("Catálogo CIE-10: {$resultado['importados']} códigos cargados o actualizados.");
        if ($resultado['omitidos'] > 0) {
            $this->line("{$resultado['omitidos']} filas omitidas (encabezado, capítulos o filas sin código válido).");
        }

        return self::SUCCESS;
    }
}
