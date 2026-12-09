<?php

namespace App\Console\Commands;

use App\Support\Salud;
use App\Sync\ClienteSync;
use App\Sync\Sincronizador;
use Illuminate\Console\Command;

/**
 * Sincroniza este centro con el central (lo hace solo el programador de tareas).
 */
class Sincronizar extends Command
{
    protected $signature = 'salud:sync {--completo : Descargar de nuevo todo lo vigente, no solo lo último}';

    protected $description = 'Envía al central los cambios del centro y descarga los nuevos';

    public function handle(ClienteSync $cliente, Sincronizador $sincronizador): int
    {
        if (! Salud::esLocal()) {
            $this->error('salud:sync se ejecuta en el servidor del centro (SALUD_MODO=local).');

            return self::FAILURE;
        }

        if (! $cliente->configurado()) {
            $this->warn('Sin SALUD_SYNC_URL o SALUD_SYNC_TOKEN: el centro funciona igual, pero no sincroniza.');

            return self::SUCCESS;
        }

        $resultado = $sincronizador->sincronizar((bool) $this->option('completo'));

        foreach ($resultado as $tipo => $log) {
            $this->line(sprintf(
                '%s: %s · %d %s, %d conflictos, %d errores%s',
                ucfirst($tipo),
                $log['exito'] ? 'correcta' : 'incompleta',
                $tipo === 'subida' ? $log['enviados'] : $log['recibidos'],
                $tipo === 'subida' ? 'enviados' : 'recibidos',
                $log['conflictos'],
                $log['errores'],
                $log['mensaje'] ? ' · '.$log['mensaje'] : '',
            ));
        }

        return $resultado['subida']['exito'] && $resultado['bajada']['exito'] ? self::SUCCESS : self::FAILURE;
    }
}
