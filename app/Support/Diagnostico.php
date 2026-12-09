<?php

namespace App\Support;

use App\Models\Centro;
use App\Respaldo\Respaldador;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Revisión de la instalación para el técnico (php artisan salud:verificar): configuración,
 * base de datos, tareas programadas, respaldos y sincronización. Los módulos agregan sus
 * propias revisiones con registrar(), sin que el núcleo los conozca.
 */
class Diagnostico
{
    public const OK = 'ok';

    public const AVISO = 'aviso';

    public const ERROR = 'error';

    /** Llave de caché que actualiza el programador de tareas cada minuto. */
    public const LATIDO = 'salud.latido';

    /** @var list<Closure(): list<array{0: string, 1: string, 2: string}>> */
    private array $extra = [];

    /**
     * @param  Closure(): list<array{0: string, 1: string, 2: string}>  $revision  Devuelve filas [nombre, estado, detalle].
     */
    public function registrar(Closure $revision): void
    {
        $this->extra[] = $revision;
    }

    /**
     * @return list<array{nombre: string, estado: string, detalle: string}>
     */
    public function revisar(): array
    {
        $filas = [
            ...$this->php(),
            ...$this->aplicacion(),
            ...$this->baseDeDatos(),
            $this->programador(),
            ...$this->respaldos(),
            ...$this->sincronizacion(),
            $this->disco(),
        ];

        foreach ($this->extra as $revision) {
            try {
                array_push($filas, ...$revision());
            } catch (Throwable $e) {
                $filas[] = ['Revisión de un módulo', self::ERROR, 'Falló: '.$e::class];
            }
        }

        return array_map(fn (array $f) => ['nombre' => $f[0], 'estado' => $f[1], 'detalle' => $f[2]], $filas);
    }

    /**
     * @return list<array{0: string, 1: string, 2: string}>
     */
    private function php(): array
    {
        $faltan = array_values(array_filter(['pdo_mysql', 'mbstring', 'openssl', 'zlib', 'fileinfo'], fn ($e) => ! extension_loaded($e)));

        return [
            ['PHP', version_compare(PHP_VERSION, '8.3.0', '>=') ? self::OK : self::ERROR, 'Versión '.PHP_VERSION.' (mínimo 8.3)'],
            ['Extensiones de PHP', $faltan ? self::ERROR : self::OK, $faltan ? 'Faltan: '.implode(', ', $faltan) : 'Completas'],
        ];
    }

    /**
     * @return list<array{0: string, 1: string, 2: string}>
     */
    private function aplicacion(): array
    {
        $produccion = app()->environment('production');
        $filas = [
            ['Clave de la aplicación', filled(config('app.key')) ? self::OK : self::ERROR, filled(config('app.key')) ? 'Configurada' : 'Falta APP_KEY: php artisan key:generate'],
            ['Entorno', $produccion ? self::OK : self::AVISO, $produccion ? 'production' : 'APP_ENV='.app()->environment().' (en el centro debe ser production)'],
            ['Modo depuración', config('app.debug') && $produccion ? self::ERROR : (config('app.debug') ? self::AVISO : self::OK),
                config('app.debug') ? 'APP_DEBUG=true muestra detalles internos a cualquiera: ponlo en false' : 'Desactivado'],
            ['Clave de la red', filled(config('salud.red_clave')) ? self::OK : self::AVISO,
                filled(config('salud.red_clave')) ? 'Configurada' : 'Falta SALUD_RED_CLAVE: los pacientes registrados en dos centros quedarían duplicados'],
        ];

        // Dentro de htdocs, Apache sirve la carpeta del proyecto: el .htaccess de la raíz protege .env.
        if (str_contains(strtolower(str_replace('\\', '/', base_path())), '/htdocs/') && ! is_file(base_path('.htaccess'))) {
            $filas[] = ['Protección de .env', self::ERROR, 'Falta el .htaccess de la raíz del proyecto: Apache podría servir el archivo .env'];
        }

        return $filas;
    }

    /**
     * @return list<array{0: string, 1: string, 2: string}>
     */
    private function baseDeDatos(): array
    {
        try {
            DB::connection()->getPdo();
        } catch (Throwable) {
            return [['Base de datos', self::ERROR, 'Sin conexión: ¿está iniciado MySQL en XAMPP? Revisa DB_* en .env']];
        }

        $migrador = app('migrator');
        $archivos = $migrador->getMigrationFiles([database_path('migrations'), ...$migrador->paths()]);
        $pendientes = $migrador->repositoryExists()
            ? count(array_diff(array_keys($archivos), $migrador->getRepository()->getRan()))
            : count($archivos);

        $filas = [
            ['Base de datos', self::OK, 'Conectada a «'.DB::connection()->getDatabaseName().'»'],
            ['Migraciones', $pendientes ? self::ERROR : self::OK, $pendientes ? "{$pendientes} pendientes: php artisan migrate --force" : 'Al día'],
        ];

        if (Salud::esLocal() && ! $pendientes) {
            $existe = Centro::where('codigo', Salud::centro())->exists();
            $filas[] = ['Centro', $existe ? self::OK : self::ERROR,
                $existe ? Salud::centro().' registrado' : Salud::centro().' no está en la base: sincroniza con el central o créalo'];
        }

        return $filas;
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function programador(): array
    {
        $latido = Cache::get(self::LATIDO);

        if (! $latido) {
            return ['Tareas programadas', self::ERROR, 'Nunca corrieron: configura el Programador de tareas de Windows (ver docs/INSTALACION.md)'];
        }

        $minutos = (int) floor((now()->getTimestamp() - $latido) / 60);

        return $minutos <= 5
            ? ['Tareas programadas', self::OK, 'Funcionando (última hace '.$minutos.' min)']
            : ['Tareas programadas', self::ERROR, "No corren desde hace {$minutos} min: revisa el Programador de tareas"];
    }

    /**
     * @return list<array{0: string, 1: string, 2: string}>
     */
    private function respaldos(): array
    {
        if (blank(config('salud.respaldo.clave'))) {
            return [['Respaldos', self::ERROR, 'Falta SALUD_RESPALDO_CLAVE: php artisan salud:respaldo --generar-clave']];
        }

        $carpeta = (string) config('salud.respaldo.carpeta');
        $filas = [];

        if (str_starts_with(realpath($carpeta) ?: $carpeta, public_path())) {
            $filas[] = ['Carpeta de respaldos', self::ERROR, 'Está dentro de public/: cualquiera podría descargarlos'];
        } elseif (str_starts_with(realpath($carpeta) ?: $carpeta, base_path())) {
            $filas[] = ['Carpeta de respaldos', self::AVISO, 'Está en el mismo disco que el sistema: mejor en otro disco o en uno externo (SALUD_RESPALDO_CARPETA)'];
        }

        $ultimo = app(Respaldador::class)->ultimo();

        if (! $ultimo) {
            $filas[] = ['Último respaldo', self::ERROR, 'No hay ninguno: php artisan salud:respaldo'];
        } else {
            $horas = (int) floor((now()->getTimestamp() - $ultimo->getMTime()) / 3600);
            $filas[] = ['Último respaldo', $horas <= 26 ? self::OK : self::ERROR, $ultimo->getFilename().' (hace '.$horas.' h)'];
        }

        return $filas;
    }

    /**
     * @return list<array{0: string, 1: string, 2: string}>
     */
    private function sincronizacion(): array
    {
        if (! Salud::esLocal()) {
            return [];
        }

        $url = (string) config('salud.sync.url');

        if ($url === '' || blank(config('salud.sync.token'))) {
            return [['Sincronización', self::AVISO, 'Sin configurar (SALUD_SYNC_URL y SALUD_SYNC_TOKEN): el centro funciona solo, sin reservas en línea']];
        }

        $filas = [];

        if (! str_starts_with($url, 'https://')) {
            $filas[] = ['Conexión con el central', self::ERROR, 'La dirección no usa https: los datos viajarían sin cifrar'];
        }

        try {
            $ultima = DB::table('sync_log')->where('exito', true)->max('fin');
        } catch (Throwable) {
            $ultima = null;
        }

        if (! $ultima) {
            $filas[] = ['Sincronización', self::AVISO, 'Todavía no hubo ninguna exitosa'];
        } else {
            $minutos = (int) now()->diffInMinutes($ultima, true);
            $filas[] = ['Sincronización', $minutos <= 60 ? self::OK : self::AVISO,
                "Última exitosa hace {$minutos} min".($minutos > 60 ? ' (¿hay internet?)' : '')];
        }

        return $filas;
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function disco(): array
    {
        $libre = @disk_free_space(storage_path());

        if ($libre === false) {
            return ['Espacio en disco', self::AVISO, 'No se pudo medir'];
        }

        $gb = round($libre / 1073741824, 1);

        return ['Espacio en disco', $gb >= 2 ? self::OK : self::ERROR, "{$gb} GB libres".($gb < 2 ? ': libera espacio' : '')];
    }
}
