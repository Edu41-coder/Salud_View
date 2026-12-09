<?php

namespace App\Console\Commands;

use App\Respaldo\CifradoRespaldo;
use App\Respaldo\Respaldador;
use Illuminate\Console\Command;
use Throwable;

/**
 * Respaldo cifrado de la base de datos. Lo corre el programador de tareas cada noche.
 */
class Respaldar extends Command
{
    protected $signature = 'salud:respaldo
        {--generar-clave : Muestra una clave nueva para SALUD_RESPALDO_CLAVE (no hace el respaldo)}';

    protected $description = 'Respalda la base de datos (cifrado) y borra los respaldos viejos';

    public function handle(Respaldador $respaldador): int
    {
        if ($this->option('generar-clave')) {
            $this->line('Clave nueva para los respaldos. Ponla en .env y guárdala también fuera de este equipo:');
            $this->newLine();
            $this->line('  SALUD_RESPALDO_CLAVE='.CifradoRespaldo::generarClave());
            $this->newLine();
            $this->warn('Sin esta clave no se puede restaurar ningún respaldo. Si cambias la clave, los respaldos anteriores siguen necesitando la anterior.');

            return self::SUCCESS;
        }

        try {
            $archivo = $respaldador->respaldar();
        } catch (Throwable $e) {
            $this->error('No se pudo hacer el respaldo: '.$e->getMessage());

            return self::FAILURE;
        }

        $borrados = $respaldador->limpiar();
        $this->info('Respaldo creado: '.$archivo.' ('.number_format(filesize($archivo) / 1048576, 1).' MB).');

        if ($borrados > 0) {
            $this->line("Respaldos viejos borrados: {$borrados}.");
        }

        return self::SUCCESS;
    }
}
