<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Centro;
use App\Models\User;
use App\Respaldo\CifradoRespaldo;
use App\Respaldo\Respaldador;
use App\Support\Diagnostico;
use Database\Seeders\RolesSeeder;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use PDOException;
use RuntimeException;
use Tests\TestCase;

/**
 * Etapa 7: respaldo cifrado de la base y revisión de la instalación (salud:verificar).
 */
class MantenimientoTest extends TestCase
{
    use RefreshDatabase;

    private string $carpeta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->carpeta = storage_path('framework/testing/respaldos-'.getmypid());
        File::deleteDirectory($this->carpeta);
        config(['salud.respaldo.carpeta' => $this->carpeta, 'salud.respaldo.clave' => CifradoRespaldo::generarClave()]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->carpeta);

        parent::tearDown();
    }

    /**
     * @return array{0: string, 1: string} [cifrado, original]
     */
    private function cifrar(string $original, ?string $clave = null): array
    {
        $entrada = fopen('php://memory', 'w+b');
        fwrite($entrada, $original);
        rewind($entrada);
        $salida = fopen('php://memory', 'w+b');
        CifradoRespaldo::conClave($clave ?? config('salud.respaldo.clave'))->cifrar($entrada, $salida);
        rewind($salida);

        return [stream_get_contents($salida), $original];
    }

    private function descifrar(string $cifrado, ?string $clave = null): string
    {
        $entrada = fopen('php://memory', 'w+b');
        fwrite($entrada, $cifrado);
        rewind($entrada);
        $salida = fopen('php://memory', 'w+b');
        CifradoRespaldo::conClave($clave ?? config('salud.respaldo.clave'))->descifrar($entrada, $salida);
        rewind($salida);

        return stream_get_contents($salida);
    }

    private function rechaza(callable $accion, string $mensaje): void
    {
        try {
            $accion();
            $this->fail('Debía rechazarse');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString($mensaje, $e->getMessage());
        }
    }

    public function test_el_cifrado_ida_y_vuelta_funciona_con_varios_bloques_y_con_un_archivo_vacio(): void
    {
        foreach (['', 'CREATE TABLE x;', random_bytes(2_500_000)] as $original) {
            [$cifrado] = $this->cifrar($original);
            $this->assertStringStartsWith(CifradoRespaldo::MAGIA, $cifrado);
            $this->assertSame($original, $this->descifrar($cifrado));
        }
    }

    public function test_un_respaldo_alterado_cortado_o_con_otra_clave_no_se_descifra(): void
    {
        [$cifrado] = $this->cifrar(random_bytes(2_200_000)); // tres bloques

        $this->rechaza(fn () => $this->descifrar($cifrado, CifradoRespaldo::generarClave()), 'la clave no es la correcta');

        $alterado = $cifrado;
        $alterado[5000] = chr(ord($alterado[5000]) ^ 1);
        $this->rechaza(fn () => $this->descifrar($alterado), 'la clave no es la correcta o el archivo está dañado');

        // Cortado justo al final de un bloque: sin la marca de final, se nota.
        $primerBloque = strlen(CifradoRespaldo::MAGIA) + 33 + unpack('N', substr($cifrado, strlen(CifradoRespaldo::MAGIA) + 29, 4))[1];
        $this->rechaza(fn () => $this->descifrar(substr($cifrado, 0, $primerBloque)), 'incompleto');

        $this->rechaza(fn () => $this->descifrar($cifrado.'x'), 'datos de más');
        $this->rechaza(fn () => $this->descifrar('otra cosa'), 'no es un respaldo');
        $this->rechaza(fn () => CifradoRespaldo::conClave('corta'), 'SALUD_RESPALDO_CLAVE');
    }

    public function test_el_comando_respalda_la_base_cifrada_y_se_puede_descifrar(): void
    {
        $respaldador = app(Respaldador::class);
        if (! is_file($respaldador->herramienta('mysqldump')) && ! str_contains((string) shell_exec('mysqldump --version'), 'Ver')) {
            $this->markTestSkipped('mysqldump no está disponible en este equipo.');
        }

        $this->artisan('salud:respaldo')->assertSuccessful()->expectsOutputToContain('Respaldo creado');

        $archivo = $respaldador->ultimo();
        $this->assertNotNull($archivo);
        $this->assertStringEndsWith(CifradoRespaldo::EXTENSION, $archivo->getFilename());
        $this->assertCount(1, File::files($this->carpeta), 'No deben quedar archivos intermedios sin cifrar');
        $this->assertStringNotContainsString('CREATE TABLE', File::get($archivo->getPathname()));

        $destino = $this->carpeta.'/descifrado.sql.gz';
        $this->artisan('salud:restaurar', ['archivo' => $archivo->getPathname(), '--descifrar-en' => $destino])->assertSuccessful();
        $sql = gzdecode(File::get($destino));
        $this->assertStringContainsString('CREATE TABLE `pacientes`', $sql);
        $this->assertStringContainsString('CREATE TABLE `cit_encuestas`', $sql);
    }

    public function test_sin_clave_no_hay_respaldo_y_la_limpieza_conserva_siempre_el_ultimo(): void
    {
        config(['salud.respaldo.clave' => null]);
        $this->artisan('salud:respaldo')->assertFailed()->expectsOutputToContain('SALUD_RESPALDO_CLAVE');
        $this->artisan('salud:respaldo --generar-clave')->assertSuccessful()->expectsOutputToContain('SALUD_RESPALDO_CLAVE=base64:');

        File::ensureDirectoryExists($this->carpeta);
        foreach (['20261101-230000' => 40, '20261120-230000' => 20, '20261125-230000' => 15] as $fecha => $dias) {
            $ruta = $this->carpeta."/salud-view-cs-test-{$fecha}".CifradoRespaldo::EXTENSION;
            File::put($ruta, 'x');
            touch($ruta, now()->subDays($dias)->getTimestamp());
        }
        File::put($this->carpeta.'/otro-archivo.txt', 'no se toca');

        config(['salud.respaldo.dias' => 30]);
        $this->assertSame(1, app(Respaldador::class)->limpiar());

        // Aunque todos sean viejos, el último queda.
        config(['salud.respaldo.dias' => 5]);
        $this->assertSame(1, app(Respaldador::class)->limpiar());
        $this->assertSame(['otro-archivo.txt', 'salud-view-cs-test-20261125-230000'.CifradoRespaldo::EXTENSION],
            collect(File::files($this->carpeta))->map->getFilename()->sort()->values()->all());
    }

    public function test_verificar_senala_lo_que_falta(): void
    {
        config(['salud.respaldo.clave' => null]);
        Cache::forget(Diagnostico::LATIDO);

        $this->artisan('salud:verificar')
            ->assertFailed()
            ->expectsOutputToContain('Falta SALUD_RESPALDO_CLAVE')
            ->expectsOutputToContain('Nunca corrieron')
            ->expectsOutputToContain('Clave de los QR'); // revisión que agrega el módulo Citas
    }

    public function test_el_diagnostico_reconoce_una_instalacion_en_orden(): void
    {
        Cache::forever(Diagnostico::LATIDO, now()->getTimestamp());
        File::ensureDirectoryExists($this->carpeta);
        File::put($this->carpeta.'/salud-view-cs-test-'.now()->format('Ymd-His').CifradoRespaldo::EXTENSION, 'x');

        $estados = collect(app(Diagnostico::class)->revisar())->pluck('estado', 'nombre');

        $this->assertSame(Diagnostico::OK, $estados['Tareas programadas']);
        $this->assertSame(Diagnostico::OK, $estados['Último respaldo']);
        $this->assertSame(Diagnostico::OK, $estados['Base de datos']);
        $this->assertSame(Diagnostico::OK, $estados['Migraciones']);
        $this->assertSame(Diagnostico::OK, $estados['Clave de los QR']);

        // Un latido viejo: el programador de tareas dejó de correr.
        $this->travel(10)->minutes();
        $this->assertSame(Diagnostico::ERROR, collect(app(Diagnostico::class)->revisar())->firstWhere('nombre', 'Tareas programadas')['estado']);
    }

    public function test_crea_la_primera_cuenta_de_una_instalacion(): void
    {
        $this->seed(RolesSeeder::class);
        $centro = Centro::factory()->create(['codigo' => 'CS-TEST']);

        $this->artisan('salud:usuario', ['usuario' => 'director.cs', '--nombre' => 'Ana Director'])
            ->expectsQuestion('Contraseña (mínimo 8 caracteres, con letras y números)', 'clave2027')
            ->expectsQuestion('Repite la contraseña', 'clave2027')
            ->expectsOutputToContain('creada como')
            ->assertSuccessful();

        $cuenta = User::where('usuario', 'director.cs')->sole();
        $this->assertTrue($cuenta->tieneRol(Rol::AdminCentro));
        $this->assertSame($centro->id, $cuenta->centro_id);
        $this->assertTrue(Hash::check('clave2027', $cuenta->password));

        // Contraseña débil o centro inexistente: no se crea nada.
        $this->artisan('salud:usuario', ['usuario' => 'otro', '--nombre' => 'Otro'])
            ->expectsQuestion('Contraseña (mínimo 8 caracteres, con letras y números)', 'corta')
            ->expectsQuestion('Repite la contraseña', 'corta')
            ->assertFailed();
        $this->artisan('salud:usuario', ['usuario' => 'otro', '--centro' => 'CS-999'])->assertFailed();
        $this->assertSame(1, User::count());
    }

    public function test_un_error_de_base_de_datos_no_deja_datos_personales_en_el_log(): void
    {
        Log::spy();
        $error = new QueryException('mariadb', 'insert into `pacientes` (`ci`, `nombres`) values (?, ?)', ['7845123', 'Rosaura'],
            new PDOException("SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry '7845123' for key 'ci'"));

        app(ExceptionHandler::class)->report($error);

        Log::shouldHaveReceived('error')->once()->withArgs(function (string $mensaje, array $contexto) {
            $texto = $mensaje.json_encode($contexto);

            return ! str_contains($texto, '7845123') && ! str_contains($texto, 'Rosaura')
                && str_contains($contexto['sql'], 'values (?, ?)');
        });
    }
}
