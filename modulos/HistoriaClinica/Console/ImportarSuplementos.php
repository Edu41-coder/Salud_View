<?php

namespace Modulos\HistoriaClinica\Console;

use Illuminate\Console\Command;
use InvalidArgumentException;
use Modulos\HistoriaClinica\Services\ImportadorSuplementos;

class ImportarSuplementos extends Command
{
    protected $signature = 'salud:suplementos {archivo? : CSV suplemento;nombre;dosis;etiqueta;cantidad;edad_dias;edad_maxima_dias (sin archivo: el de referencia)}';

    protected $description = 'Carga o actualiza el esquema de suplementos del menor de 5 años (hierro, vitamina A, chispitas)';

    public function handle(ImportadorSuplementos $importador): int
    {
        try {
            $filas = $importador->importar($this->argument('archivo') ?? ImportadorSuplementos::REFERENCIA);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Esquema de suplementos cargado: {$filas} dosis.");
        if (! $this->argument('archivo')) {
            $this->warn('Es el esquema de referencia: revísalo con el programa de nutrición del SEDES.');
        }

        return self::SUCCESS;
    }
}
