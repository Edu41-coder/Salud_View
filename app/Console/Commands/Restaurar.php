<?php

namespace App\Console\Commands;

use App\Respaldo\Respaldador;
use Illuminate\Console\Command;
use Throwable;

/**
 * Restaura un respaldo cifrado. Reemplaza los datos de la base: se pide confirmación.
 */
class Restaurar extends Command
{
    protected $signature = 'salud:restaurar
        {archivo : Ruta del respaldo (.sql.gz.cif)}
        {--base= : Restaurar en otra base (ya creada) en lugar de la de la aplicación}
        {--descifrar-en= : Solo descifrar a este archivo .sql.gz, sin tocar ninguna base}
        {--force : No pedir confirmación}';

    protected $description = 'Restaura (o solo descifra) un respaldo de la base de datos';

    public function handle(Respaldador $respaldador): int
    {
        $archivo = (string) $this->argument('archivo');

        if (! is_file($archivo)) {
            $this->error("No existe el archivo {$archivo}.");

            return self::FAILURE;
        }

        try {
            if ($destino = $this->option('descifrar-en')) {
                $respaldador->descifrar($archivo, $destino);
                $this->info("Respaldo descifrado en {$destino}. Contiene datos personales: bórralo apenas termines.");

                return self::SUCCESS;
            }

            $base = $this->option('base') ?: config('database.connections.'.config('database.default').'.database');

            if (! $this->option('force') && ! $this->confirm("Se reemplazarán los datos de la base «{$base}» con este respaldo. ¿Continuar?")) {
                return self::FAILURE;
            }

            $respaldador->restaurar($archivo, $this->option('base') ?: null);
        } catch (Throwable $e) {
            $this->error('No se pudo restaurar: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Respaldo restaurado en la base «{$base}».");

        return self::SUCCESS;
    }
}
