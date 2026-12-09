<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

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
     * Reinicia la aplicación con otras variables de entorno
     * (p. ej. SALUD_MODO=central o SALUD_MODULOS vacío).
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
