<?php

namespace Tests\Feature;

use App\Enums\Rol;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ModulosTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_modulo_activo_aparece_en_el_inicio(): void
    {
        $this->actingAs($this->usuarioCon(Rol::AdminCentro))
            ->get('/')
            ->assertOk()
            ->assertSee('Citas')
            ->assertSee(route('citas.inicio'));
    }

    public function test_las_rutas_de_un_modulo_activo_exigen_sesion(): void
    {
        $this->get('/citas')->assertRedirect(route('login'));
    }

    public function test_un_modulo_inactivo_no_carga_sus_rutas(): void
    {
        $this->conEntorno(['SALUD_MODULOS' => '']);

        $this->get('/citas')->assertNotFound();
    }

    public function test_un_modulo_desconocido_detiene_el_arranque(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Módulo desconocido en SALUD_MODULOS: 'inexistente'");

        $this->conEntorno(['SALUD_MODULOS' => 'citas, inexistente']);
    }
}
