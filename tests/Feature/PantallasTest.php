<?php

namespace Tests\Feature;

use App\Models\Centro;
use App\Models\CentroServicio;
use App\Models\Consultorio;
use App\Models\Paciente;
use App\Models\Personal;
use App\Models\Servicio;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RolesSeeder;
use Database\Seeders\ServiciosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modulos\Citas\Models\Cita;
use Modulos\Citas\Models\Horario;
use Tests\TestCase;

/**
 * Abre todas las pantallas con los datos de demostración, para detectar errores en las vistas.
 */
class PantallasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // El centro de demostración es CS-001: así se crean también sus citas con QR.
        config(['salud.centro' => 'CS-001']);
        $this->seed([RolesSeeder::class, ServiciosSeeder::class, DemoSeeder::class]);
    }

    public function test_pantallas_del_administrador_del_centro(): void
    {
        $this->actingAs(User::where('usuario', 'admin.centro')->sole());

        $urls = [
            route('inicio'),
            route('pacientes.index'), route('pacientes.create'),
            route('pacientes.show', Paciente::first()), route('pacientes.edit', Paciente::first()),
            route('personal.index'), route('personal.create'), route('personal.edit', Personal::first()),
            route('consultorios.index'), route('consultorios.create'), route('consultorios.edit', Consultorio::first()),
            route('centro-servicios.index'), route('centro-servicios.create'), route('centro-servicios.edit', CentroServicio::first()),
            route('usuarios.index'), route('usuarios.create'),
            route('usuarios.edit', User::where('usuario', 'dra.mamani')->sole()),
            route('citas.inicio'), route('citas.horarios.index'), route('citas.horarios.create'),
            route('citas.horarios.edit', Horario::first()),
            route('citas.agenda.index'), route('citas.agenda.index', ['fecha' => today()->addDays(30)->toDateString()]),
            route('citas.bloqueos.index'), route('citas.bloqueos.create'),
            route('citas.feriados.index'),
            route('citas.ventanilla.index'), route('citas.ventanilla.index', ['q' => 'a']),
            route('citas.ventanilla.paciente', Paciente::first()),
            route('citas.consultorio.index'), route('citas.consultorio.index', ['personal_id' => Personal::first()->id]),
            route('citas.pantalla.index'), route('citas.pantalla.estado'),
            route('citas.qr.index'), route('citas.reservas.index'),
            route('sincronizacion.index'),
            route('citas.reservas.comprobante', Cita::firstOrFail()),
            route('citas.reservas.create', [Paciente::first(), 'servicio_id' => Servicio::where('codigo', 'MGEN')->value('id')]),
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_pantallas_del_administrador_central(): void
    {
        $this->actingAs(User::where('usuario', 'admin')->sole());

        foreach ([
            route('inicio'),
            route('admin.centros.index'), route('admin.centros.create'), route('admin.centros.edit', Centro::first()),
            route('admin.servicios.index'), route('admin.servicios.create'), route('admin.servicios.edit', Servicio::first()),
            route('usuarios.index'), route('usuarios.create'),
            route('usuarios.edit', User::where('usuario', 'ventanilla')->sole()),
            route('citas.feriados.index'), route('citas.feriados.create'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_pantallas_de_ventanilla_consultorio_y_pantalla(): void
    {
        $this->actingAs(User::where('usuario', 'ventanilla')->sole())->get(route('citas.ventanilla.index'))->assertOk();
        $this->actingAs(User::where('usuario', 'dra.mamani')->sole())->get(route('citas.consultorio.index'))->assertOk()->assertSee('Rosa Mamani Quispe');
        $this->actingAs(User::where('usuario', 'pantalla')->sole())->get(route('citas.pantalla.index'))->assertOk();
    }

    public function test_el_menu_muestra_solo_lo_que_cada_rol_puede_usar(): void
    {
        $this->actingAs(User::where('usuario', 'ventanilla')->sole())
            ->get(route('inicio'))
            ->assertSee('Pacientes')
            ->assertDontSee('Consultorios')
            ->assertDontSee('Catálogo de servicios');
    }
}
