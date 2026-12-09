<?php

namespace Modulos\Citas\Console;

use App\Models\Centro;
use App\Support\Salud;
use Illuminate\Console\Command;
use Modulos\Citas\Models\ClaveQr as ClaveQrModelo;
use Modulos\Citas\Services\Qr\ClavesQr;

/**
 * Genera, instala o rota la clave con la que un centro firma sus QR.
 *
 *   Central: php artisan salud:qr-clave --centro=CS-045        (la guarda cifrada y la muestra una vez)
 *   Local:   php artisan salud:qr-clave                          (genera una nueva en .env)
 *            php artisan salud:qr-clave --clave=base64:...       (instala la que dio el central)
 *
 * Al rotar, la clave actual pasa a "anterior": los QR ya entregados siguen valiendo.
 */
class ClaveQr extends Command
{
    protected $signature = 'salud:qr-clave
        {--centro= : Código del centro (solo en el servidor central)}
        {--clave= : Instalar esta clave en lugar de generar una (solo en el servidor local)}
        {--force : No pedir confirmación}';

    protected $description = 'Genera o rota la clave QR de un centro (SALUD_QR_KEY)';

    public function handle(): int
    {
        return Salud::esCentral() ? $this->central() : $this->local();
    }

    private function central(): int
    {
        $centro = Centro::where('codigo', (string) $this->option('centro'))->first();

        if (! $centro) {
            $this->error('Indica un centro existente: --centro=CS-045');

            return self::FAILURE;
        }

        $registro = ClaveQrModelo::firstOrNew(['centro_id' => $centro->id]);

        if ($registro->exists && ! $this->confirmar("El centro {$centro->codigo} ya tiene clave. ¿Rotarla?")) {
            return self::FAILURE;
        }

        $clave = ClavesQr::generar();
        $registro->fill([
            'clave_anterior' => $registro->exists ? $registro->clave : null,
            'clave' => $clave,
            'rotada_en' => $registro->exists ? now() : null,
        ])->save();

        $this->info("Clave QR del centro {$centro->codigo} guardada (cifrada).");
        $this->line('Instálala en el servidor local del centro con:');
        $this->line("  php artisan salud:qr-clave --clave={$clave}");
        $this->warn('No la envíes por correo ni chat sin cifrar. No se volverá a mostrar.');

        return self::SUCCESS;
    }

    private function local(): int
    {
        $archivo = app()->environmentFilePath();

        if (! is_file($archivo) || ! is_writable($archivo)) {
            $this->error("No se puede escribir {$archivo}.");

            return self::FAILURE;
        }

        $clave = (string) ($this->option('clave') ?: ClavesQr::generar());
        ClavesQr::decodificar($clave); // valida el formato

        $actual = (string) config('citas.qr.clave');

        if ($actual !== '' && ! $this->confirmar('El centro ya tiene clave QR. ¿Rotarla? La actual seguirá validando los QR ya entregados.')) {
            return self::FAILURE;
        }

        $contenido = file_get_contents($archivo);
        $contenido = $this->escribir($contenido, 'SALUD_QR_KEY_ANTERIOR', $actual);
        $contenido = $this->escribir($contenido, 'SALUD_QR_KEY', $clave);
        file_put_contents($archivo, $contenido);

        $this->info($actual === '' ? 'Clave QR instalada en .env.' : 'Clave QR rotada: la anterior quedó en SALUD_QR_KEY_ANTERIOR.');
        if (! $this->option('clave')) {
            $this->warn('Si este centro también recibe reservas en línea, la clave debe ser la misma en el servidor central.');
        }
        $this->line('Si la configuración está en caché, ejecuta "php artisan config:clear".');

        return self::SUCCESS;
    }

    private function escribir(string $contenido, string $variable, string $valor): string
    {
        $linea = "{$variable}={$valor}";
        $patron = '/^'.preg_quote($variable, '/').'=.*$/m';

        return preg_match($patron, $contenido)
            ? preg_replace($patron, str_replace(['\\', '$'], ['\\\\', '\\$'], $linea), $contenido)
            : rtrim($contenido)."\n{$linea}\n";
    }

    private function confirmar(string $pregunta): bool
    {
        return $this->option('force') || $this->confirm($pregunta);
    }
}
