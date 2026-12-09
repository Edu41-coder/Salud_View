<?php

namespace App\Console\Commands;

use App\Models\Centro;
use App\Support\Salud;
use Illuminate\Console\Command;

/**
 * En el central: crea (o renueva) el token con el que un centro se sincroniza.
 */
class TokenSync extends Command
{
    protected $signature = 'salud:sync-token {centro : Código del centro, p. ej. CS-045} {--revocar : Solo anular el token actual}';

    protected $description = 'Crea o revoca el token de sincronización de un centro (servidor central)';

    public function handle(): int
    {
        if (! Salud::esCentral()) {
            $this->error('Los tokens se crean en el servidor central (SALUD_MODO=central).');

            return self::FAILURE;
        }

        $centro = Centro::where('codigo', $this->argument('centro'))->first();
        if (! $centro) {
            $this->error('No existe el centro '.$this->argument('centro').'.');

            return self::FAILURE;
        }

        // Un solo token vigente por centro.
        $centro->tokens()->delete();

        if ($this->option('revocar')) {
            $this->info("Token del centro {$centro->codigo} revocado: ya no puede sincronizar.");

            return self::SUCCESS;
        }

        $token = $centro->createToken('sync', ['sync'])->plainTextToken;

        $this->info("Token del centro {$centro->codigo} creado. Ponlo en el .env del servidor del centro:");
        $this->line("  SALUD_SYNC_TOKEN={$token}");
        $this->warn('No se volverá a mostrar. Si se pierde o se filtra, genera otro (el anterior deja de valer).');

        return self::SUCCESS;
    }
}
