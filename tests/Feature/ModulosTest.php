<?php

namespace Tests\Feature;

use InvalidArgumentException;
use Tests\TestCase;

class ModulosTest extends TestCase
{
    public function test_un_modulo_activo_aparece_en_el_inicio(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Citas')
            ->assertSee(route('citas.inicio'));
    }

    public function test_un_modulo_inactivo_no_carga_sus_rutas(): void
    {
        $this->conEntorno(['SALUD_MODULOS' => '']);

        $this->get('/citas')->assertNotFound();
        $this->get('/')->assertSee('No hay módulos activos');
    }

    public function test_un_modulo_desconocido_detiene_el_arranque(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Módulo desconocido en SALUD_MODULOS: 'inexistente'");

        $this->conEntorno(['SALUD_MODULOS' => 'citas, inexistente']);
    }
}
