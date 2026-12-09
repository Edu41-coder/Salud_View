<?php

namespace Tests;

use App\Enums\Rol;
use App\Models\Centro;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\Models\Role;

abstract class TestCase extends BaseTestCase
{
    /** @var array<string, string|false> Valores originales de las variables cambiadas. */
    private array $entornoOriginal = [];

    protected function setUp(): void
    {
        parent::setUp();

        // Las pruebas no dependen de los estilos compilados.
        $this->withoutVite();
    }

    /**
     * Crea un usuario con un rol (y su centro, si el rol es de un centro).
     * Requiere RefreshDatabase en la clase de prueba.
     */
    protected function usuarioCon(Rol $rol, ?Centro $centro = null): User
    {
        if (! Role::query()->exists()) {
            $this->seed(RolesSeeder::class);
        }

        return User::factory()->conRol($rol, $centro)->create();
    }

    /**
     * Reinicia la aplicación con otras variables de entorno
     * (p. ej. SALUD_MODO=central o SALUD_MODULOS vacío).
     * No combinar con datos de RefreshDatabase: la aplicación nueva usa otra conexión.
     *
     * @param  array<string, string>  $variables
     */
    protected function conEntorno(array $variables): void
    {
        foreach ($variables as $nombre => $valor) {
            if (! array_key_exists($nombre, $this->entornoOriginal)) {
                $this->entornoOriginal[$nombre] = getenv($nombre);
            }
            $this->asignarVariable($nombre, $valor);
        }

        $this->refreshApplication();
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        foreach ($this->entornoOriginal as $nombre => $valor) {
            $this->asignarVariable($nombre, $valor);
        }
        $this->entornoOriginal = [];

        parent::tearDown();
    }

    private function asignarVariable(string $nombre, string|false $valor): void
    {
        if ($valor === false) {
            putenv($nombre);
            unset($_ENV[$nombre], $_SERVER[$nombre]);

            return;
        }

        putenv("{$nombre}={$valor}");
        $_ENV[$nombre] = $_SERVER[$nombre] = $valor;
    }
}
