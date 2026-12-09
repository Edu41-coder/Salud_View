<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Centro;
use App\Models\Consultorio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cada rol ve solo lo que le corresponde, y cada centro solo sus datos.
 */
class AutorizacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admision_no_administra_el_personal(): void
    {
        $this->actingAs($this->usuarioCon(Rol::Admision))
            ->get(route('personal.index'))
            ->assertForbidden();
    }

    public function test_admision_si_ve_pacientes(): void
    {
        $this->actingAs($this->usuarioCon(Rol::Admision))
            ->get(route('pacientes.index'))
            ->assertOk();
    }

    public function test_la_pantalla_de_turnos_no_ve_pacientes(): void
    {
        $this->actingAs($this->usuarioCon(Rol::Pantalla))
            ->get(route('pacientes.index'))
            ->assertForbidden();
    }

    public function test_un_admin_de_centro_no_edita_datos_de_otro_centro(): void
    {
        $ajeno = Consultorio::factory()->create();

        $this->actingAs($this->usuarioCon(Rol::AdminCentro))
            ->put(route('consultorios.update', $ajeno), ['nombre' => 'Hackeado', 'activo' => 1])
            ->assertForbidden();

        $this->assertNotSame('Hackeado', $ajeno->fresh()->nombre);
    }

    public function test_un_admin_de_centro_solo_lista_sus_consultorios(): void
    {
        $centro = Centro::factory()->create();
        Consultorio::factory()->create(['centro_id' => $centro->id, 'nombre' => 'Consultorio Propio']);
        Consultorio::factory()->create(['nombre' => 'Consultorio Ajeno']);

        $this->actingAs($this->usuarioCon(Rol::AdminCentro, $centro))
            ->get(route('consultorios.index'))
            ->assertSee('Consultorio Propio')
            ->assertDontSee('Consultorio Ajeno');
    }

    public function test_solo_el_admin_central_gestiona_centros_y_catalogo(): void
    {
        $this->actingAs($this->usuarioCon(Rol::AdminCentro))
            ->get(route('admin.centros.index'))->assertForbidden();

        $central = $this->usuarioCon(Rol::AdminCentral);
        $this->actingAs($central)->get(route('admin.centros.index'))->assertOk();
        $this->actingAs($central)->get(route('admin.servicios.index'))->assertOk();
    }

    public function test_el_admin_central_crea_un_centro_y_el_nivel_se_deduce_del_tipo(): void
    {
        $this->actingAs($this->usuarioCon(Rol::AdminCentral))
            ->post(route('admin.centros.store'), [
                'codigo' => 'hb-010',
                'nombre' => 'Hospital Municipal Los Andes',
                'tipo' => 'hospital_segundo_nivel',
                'departamento' => 'LP',
                'municipio' => 'El Alto',
                'activo' => 1,
            ])
            ->assertRedirect(route('admin.centros.index'));

        $this->assertDatabaseHas('centros', ['codigo' => 'HB-010', 'nivel' => 2]);
    }
}
