<?php

namespace Modulos\Vacunas\Console;

use Illuminate\Console\Command;
use Modulos\Vacunas\Services\RecordatorioVacunas;

/**
 * Pone en la cola de avisos el recordatorio de vacunas pendientes (Etapa 14): un aviso
 * por mes como mucho a cada familia. Programado los lunes en el centro.
 */
class RecordarVacunas extends Command
{
    protected $signature = 'salud:recordar-vacunas';

    protected $description = 'Avisa por SMS o WhatsApp a las familias de los niños con vacunas pendientes';

    public function handle(RecordatorioVacunas $recordatorio): int
    {
        $this->info("{$recordatorio->encolar()} recordatorios nuevos en la cola.");

        return self::SUCCESS;
    }
}
