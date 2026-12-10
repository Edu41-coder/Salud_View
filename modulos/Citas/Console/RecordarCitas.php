<?php

namespace Modulos\Citas\Console;

use Illuminate\Console\Command;
use Modulos\Citas\Services\AvisosCitas;

/**
 * Pone en la cola de avisos el recordatorio de las citas de mañana (Etapa 14). Corre cada
 * hora; repetirlo no duplica avisos.
 */
class RecordarCitas extends Command
{
    protected $signature = 'salud:recordar-citas';

    protected $description = 'Pone en la cola el recordatorio por SMS o WhatsApp de las citas de mañana';

    public function handle(AvisosCitas $avisos): int
    {
        $this->info("{$avisos->recordatorios()} recordatorios nuevos en la cola.");

        return self::SUCCESS;
    }
}
