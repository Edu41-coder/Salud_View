<?php

namespace Modulos\Citas\Console;

use Illuminate\Console\Command;
use Modulos\Citas\Services\LiberadorCupos;

class LiberarCupos extends Command
{
    protected $signature = 'salud:liberar-cupos';

    protected $description = 'Pasa a la ventanilla los cupos en línea del día que nadie reservó antes de la hora de corte';

    public function handle(LiberadorCupos $liberador): int
    {
        $liberados = $liberador->liberar();
        $this->info("{$liberados} cupos en línea pasaron a presencial.");

        return self::SUCCESS;
    }
}
