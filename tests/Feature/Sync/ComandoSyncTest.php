<?php

namespace Tests\Feature\Sync;

use App\Enums\Rol;
use App\Models\Centro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * salud:sync y el panel del centro cuando no hay central configurado o no hay conexión.
 */
class ComandoSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_sin_central_configurado_el_centro_funciona_igual(): void
    {
        Http::preventStrayRequests();

        $this->artisan('salud:sync')->expectsOutputToContain('no sincroniza')->assertSuccessful();

        $this->actingAs($this->usuarioCon(Rol::AdminCentro, Centro::factory()->create()))
            ->get(route('sincronizacion.index'))
            ->assertOk()
            ->assertSee('no está conectado a un servidor central')
            ->assertDontSee('Sincronizar ahora');
    }

    public function test_sin_conexion_el_comando_avisa_y_no_falla_la_atencion(): void
    {
        config(['salud.sync.url' => 'https://central.ejemplo.bo', 'salud.sync.token' => '1|abc']);
        Http::fake(['*' => Http::failedConnection()]);

        $this->artisan('salud:sync')->expectsOutputToContain('Sin conexión con el central')->assertFailed();

        $this->actingAs($this->usuarioCon(Rol::AdminCentro, Centro::factory()->create()))
            ->post(route('sincronizacion.sincronizar'))
            ->assertSessionHas('exito', fn (string $m) => str_contains($m, 'se reintentará solo'));
    }

    public function test_el_panel_avisa_si_la_direccion_del_central_no_usa_https(): void
    {
        config(['salud.sync.url' => 'http://central.ejemplo.bo', 'salud.sync.token' => '1|abc']);

        $this->actingAs($this->usuarioCon(Rol::AdminCentro, Centro::factory()->create()))
            ->get(route('sincronizacion.index'))
            ->assertSee('viajarían sin cifrar');
    }

    public function test_solo_el_administrador_ve_la_sincronizacion(): void
    {
        $centro = Centro::factory()->create();

        $this->actingAs($this->usuarioCon(Rol::Admision, $centro))->get(route('sincronizacion.index'))->assertForbidden();
        $this->actingAs($this->usuarioCon(Rol::Medico, $centro))->post(route('sincronizacion.sincronizar'))->assertForbidden();
    }
}
