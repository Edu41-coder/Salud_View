<?php

namespace Modulos\HistoriaClinica\Console;

use Illuminate\Console\Command;
use Modulos\HistoriaClinica\Services\RecordatorioControles;

/** Pone en la cola de avisos los controles materno-infantiles de mañana (Etapa 15). */
class RecordarControles extends Command
{
    protected $signature = 'salud:recordar-controles';

    protected $description = 'Avisa por SMS o WhatsApp de los controles prenatales, de puerperio y de crecimiento de mañana';

    public function handle(RecordatorioControles $recordatorio): int
    {
        $this->info("{$recordatorio->encolar()} recordatorios nuevos en la cola.");

        return self::SUCCESS;
    }
}
