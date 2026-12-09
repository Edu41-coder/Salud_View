<?php

namespace App\Respaldo;

use App\Support\Salud;
use Illuminate\Support\Facades\File;
use RuntimeException;
use SplFileInfo;
use Symfony\Component\Process\Process;

/**
 * Respaldo diario de la base de datos: volcado con mysqldump → gzip → cifrado.
 * Los archivos intermedios (sin cifrar) se borran siempre, aunque algo falle.
 *
 * La contraseña de la base se pasa por la variable MYSQL_PWD, nunca en la línea de
 * comandos (ahí la vería cualquier usuario del equipo).
 */
class Respaldador
{
    /** Herramientas de XAMPP en Windows, si no se configuró otra ruta. */
    private const XAMPP = 'C:\\xampp\\mysql\\bin\\';

    /**
     * @return string Ruta del respaldo creado.
     */
    public function respaldar(): string
    {
        $cifrado = CifradoRespaldo::conClave(config('salud.respaldo.clave'));
        $carpeta = $this->carpeta();
        $base = $carpeta.DIRECTORY_SEPARATOR.'salud-view-'.strtolower(Salud::identidad()).'-'.now()->format('Ymd-His');
        $sql = $base.'.sql.tmp';
        $gz = $base.'.gz.tmp';
        $destino = $base.CifradoRespaldo::EXTENSION;

        try {
            $bd = $this->conexion();
            $this->ejecutar([
                $this->herramienta('mysqldump'),
                '--host='.$bd['host'], '--port='.$bd['port'], '--user='.$bd['username'],
                '--single-transaction', '--quick', '--routines', '--triggers',
                '--default-character-set=utf8mb4',
                '--result-file='.$sql,
                $bd['database'],
            ], $bd['password']);

            $this->copiar($sql, 'compress.zlib://'.$gz);
            $this->copiar($gz, $destino, fn ($entrada, $salida) => $cifrado->cifrar($entrada, $salida));
        } catch (\Throwable $e) {
            File::delete($destino);

            throw $e;
        } finally {
            File::delete([$sql, $gz]);
        }

        return $destino;
    }

    /**
     * Restaura un respaldo en la base indicada (por defecto, la de la aplicación).
     */
    public function restaurar(string $archivo, ?string $baseDestino = null): void
    {
        $gz = $archivo.'.gz.tmp';

        try {
            $this->descifrar($archivo, $gz);
            $bd = $this->conexion();
            $entrada = fopen('compress.zlib://'.$gz, 'rb');

            try {
                $this->ejecutar([
                    $this->herramienta('mysql'),
                    '--host='.$bd['host'], '--port='.$bd['port'], '--user='.$bd['username'],
                    '--default-character-set=utf8mb4',
                    $baseDestino ?? $bd['database'],
                ], $bd['password'], $entrada);
            } finally {
                fclose($entrada);
            }
        } finally {
            File::delete($gz);
        }
    }

    /**
     * Deja el respaldo descifrado (todavía comprimido con gzip) en $destino.
     */
    public function descifrar(string $archivo, string $destino): void
    {
        $cifrado = CifradoRespaldo::conClave(config('salud.respaldo.clave'));

        try {
            $this->copiar($archivo, $destino, fn ($entrada, $salida) => $cifrado->descifrar($entrada, $salida));
        } catch (\Throwable $e) {
            File::delete($destino);

            throw $e;
        }
    }

    /**
     * Borra los respaldos más viejos que los días configurados. Siempre deja el último.
     *
     * @return int Cantidad de archivos borrados.
     */
    public function limpiar(): int
    {
        $limite = now()->subDays((int) config('salud.respaldo.dias'))->getTimestamp();
        $ultimo = $this->ultimo();
        $borrados = 0;

        foreach ($this->respaldos() as $archivo) {
            if ($archivo->getMTime() < $limite && $archivo->getPathname() !== $ultimo?->getPathname()) {
                File::delete($archivo->getPathname());
                $borrados++;
            }
        }

        return $borrados;
    }

    public function ultimo(): ?SplFileInfo
    {
        return collect($this->respaldos())->sortByDesc(fn (SplFileInfo $f) => $f->getFilename())->first();
    }

    /**
     * @return list<SplFileInfo>
     */
    public function respaldos(): array
    {
        $carpeta = (string) config('salud.respaldo.carpeta');

        if (! is_dir($carpeta)) {
            return [];
        }

        return array_values(array_filter(
            File::files($carpeta),
            fn (SplFileInfo $f) => str_ends_with($f->getFilename(), CifradoRespaldo::EXTENSION),
        ));
    }

    public function carpeta(): string
    {
        $carpeta = rtrim((string) config('salud.respaldo.carpeta'), '\\/');
        File::ensureDirectoryExists($carpeta);

        return $carpeta;
    }

    /**
     * Ruta de mysqldump o mysql: la configurada, la de XAMPP o la del PATH.
     */
    public function herramienta(string $nombre): string
    {
        $configurada = config("salud.respaldo.{$nombre}");

        if (filled($configurada)) {
            return $configurada;
        }

        $xampp = self::XAMPP.$nombre.'.exe';

        return PHP_OS_FAMILY === 'Windows' && is_file($xampp) ? $xampp : $nombre;
    }

    /**
     * @return array{host: string, port: int|string, username: string, password: ?string, database: string}
     */
    private function conexion(): array
    {
        return config('database.connections.'.config('database.default'));
    }

    /**
     * @param  list<string>  $comando
     * @param  resource|null  $entrada
     */
    private function ejecutar(array $comando, ?string $password, $entrada = null): void
    {
        $proceso = new Process($comando, null, ['MYSQL_PWD' => (string) $password], $entrada, 3600);
        $proceso->run();

        if (! $proceso->isSuccessful()) {
            // Solo el código de salida: el mensaje podría incluir datos de la base.
            throw new RuntimeException(basename($comando[0]).' terminó con el código '.$proceso->getExitCode().'.');
        }
    }

    private function copiar(string $origen, string $destino, ?callable $transformar = null): void
    {
        $entrada = fopen($origen, 'rb');
        $salida = fopen($destino, 'wb');

        try {
            $transformar ? $transformar($entrada, $salida) : stream_copy_to_stream($entrada, $salida);
        } finally {
            fclose($entrada);
            fclose($salida);
        }
    }
}
