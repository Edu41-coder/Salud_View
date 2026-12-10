<?php

namespace Modulos\Vacunas\Console;

use Illuminate\Console\Command;
use InvalidArgumentException;
use Modulos\Vacunas\Services\ImportadorEsquema;

class ImportarEsquema extends Command
{
    protected $signature = 'salud:pai {archivo? : CSV vacuna;nombre;protege;dosis;etiqueta;edad_dias;edad_maxima_dias;sexo (sin archivo: el de referencia)}';

    protected $description = 'Carga o actualiza el esquema de vacunación (PAI)';

    public function handle(ImportadorEsquema $importador): int
    {
        try {
            $filas = $importador->importar($this->argument('archivo') ?? ImportadorEsquema::BASICO);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Esquema cargado: {$filas} dosis.");

        return self::SUCCESS;
    }
}
