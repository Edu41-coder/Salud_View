<?php

namespace Tests\Feature;

use InvalidArgumentException;
use Tests\TestCase;

/**
 * Modos central y local. Se revisa la pantalla de ingreso, que no requiere base de datos.
 */
class ModosTest extends TestCase
{
    public function test_modo_local_muestra_el_centro(): void
    {
        $this->get('/ingresar')
            ->assertOk()
            ->assertSee('Centro CS-TEST · modo local');
    }

    public function test_modo_central_muestra_el_servidor_central(): void
    {
        $this->conEntorno(['SALUD_MODO' => 'central']);

        $this->get('/ingresar')
            ->assertOk()
            ->assertSee('Servidor central')
            ->assertDontSee('CS-TEST');
    }

    public function test_un_modo_invalido_detiene_el_arranque(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('SALUD_MODO inválido');

        $this->conEntorno(['SALUD_MODO' => 'otro']);
    }

    public function test_el_modo_local_exige_codigo_de_centro(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('SALUD_CENTRO es obligatorio');

        $this->conEntorno(['SALUD_CENTRO' => '']);
    }
}
