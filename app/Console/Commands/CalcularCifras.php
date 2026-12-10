<?php

namespace App\Console\Commands;

use App\Support\Cifras\GeneradorCifras;
use App\Support\Salud;
use Illuminate\Console\Command;

/**
 * Calcula las cifras de los reportes del centro para el consolidado municipal (Etapa 11).
 * Corre cada noche antes de la sincronización completa.
 */
class CalcularCifras extends Command
{
    protected $signature = 'salud:cifras
        {--meses=2 : Meses a recalcular, contando el actual}
        {--semanas=3 : Semanas epidemiológicas a recalcular, contando la actual}';

    protected $description = 'Calcula las cifras de los reportes del centro (solo números) para el consolidado del central';

    public function handle(GeneradorCifras $generador): int
    {
        if (! Salud::esLocal()) {
            $this->error('Las cifras se calculan en cada centro (SALUD_MODO=local); el central las recibe al sincronizar.');

            return self::FAILURE;
        }

        $filas = $generador->generar(max(1, (int) $this->option('meses')), max(1, (int) $this->option('semanas')));
        $this->info("{$filas} cifras calculadas. Suben al central con la próxima sincronización.");

        return self::SUCCESS;
    }
}
