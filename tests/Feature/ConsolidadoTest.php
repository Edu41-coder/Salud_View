<?php

namespace Tests\Feature;

use App\Enums\Departamento;
use App\Enums\Rol;
use App\Models\Centro;
use App\Models\Cifra;
use App\Models\Paciente;
use App\Models\User;
use App\Support\Cifras\Consolidador;
use App\Support\Cifras\PeriodoCifras;
use App\Support\Reportes;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RolesSeeder;
use Database\Seeders\ServiciosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modulos\HistoriaClinica\Services\ReportesClinicos;
use Tests\TestCase;

/**
 * Etapa 11: consolidado municipal. Cada centro calcula sus cifras (solo números), suben
 * con la sincronización y el central las suma por municipio. El responsable municipal
 * ve solo su municipio.
 */
class ConsolidadoTest extends TestCase
{
    use RefreshDatabase;

    private Centro $centro;

    protected function setUp(): void
    {
        parent::setUp();
        config(['salud.centro' => 'CS-001']);
        $this->seed([RolesSeeder::class, ServiciosSeeder::class, DemoSeeder::class]);
        $this->centro = Centro::where('codigo', 'CS-001')->sole();
    }

    public function test_el_centro_calcula_sus_cifras_sin_datos_de_pacientes_y_las_anota_para_subir(): void
    {
        DB::table('cifras')->delete();
        DB::table('sync_outbox')->where('entidad', 'cifras')->delete();

        $this->artisan('salud:cifras')->assertSuccessful();

        // Cada reporte mensual × 2 meses + vigilancia × 3 semanas: con todos los módulos de
        // phpunit.xml, 7 mensuales (producción, morbilidad, programas, farmacia, vacunas,
        // odontología, referencias) = 17.
        $esperadas = collect(app(Reportes::class)->consolidables())->sum(fn ($r) => $r['periodicidad'] === PeriodoCifras::SEMANA ? 3 : 2);
        $this->assertSame($esperadas, Cifra::count());
        $ids = Cifra::orderBy('id')->pluck('id')->all();
        $this->assertSame($esperadas, DB::table('sync_outbox')->where('entidad', 'cifras')->distinct()->count('entidad_id'));

        $mes = PeriodoCifras::recientes(PeriodoCifras::MES, 1)[0];
        $produccion = Cifra::where(['reporte' => 'historia.produccion', 'periodo' => $mes])->sole();
        $this->assertSame($this->centro->id, $produccion->centro_id);
        $this->assertSame(
            app(ReportesClinicos::class)->produccion($this->centro->id, PeriodoCifras::rango($mes))['totales'],
            $produccion->datos['totales'],
        );
        $this->assertArrayNotHasKey('profesionales', $produccion->datos);

        // Recalcular no duplica: mismos ids (UUID v5 de centro, reporte y periodo).
        $this->artisan('salud:cifras')->assertSuccessful();
        $this->assertSame($ids, Cifra::orderBy('id')->pluck('id')->all());

        // Ningún dato de una persona en lo que sube.
        $todo = DB::table('cifras')->pluck('datos')->join(' ');
        foreach (Paciente::whereNotNull('ci')->get() as $paciente) {
            $this->assertStringNotContainsString($paciente->ci, $todo);
            $this->assertStringNotContainsString($paciente->nombre_completo, $todo);
        }
        $this->assertStringNotContainsString('Mamani Quispe', $todo); // ni los profesionales
    }

    public function test_el_central_suma_los_centros_del_municipio(): void
    {
        $vecino = Centro::factory()->create(['departamento' => Departamento::LaPaz, 'municipio' => 'La Paz', 'nombre' => 'Centro Vecino']);
        $sinDatos = Centro::factory()->create(['departamento' => Departamento::LaPaz, 'municipio' => 'La Paz', 'nombre' => 'Centro Callado']);
        $lejano = Centro::factory()->create(['departamento' => Departamento::SantaCruz, 'municipio' => 'Montero', 'nombre' => 'Centro Lejano']);
        foreach ([$vecino, $lejano] as $otro) {
            $this->copiarCifras($otro);
        }

        $mes = PeriodoCifras::recientes(PeriodoCifras::MES, 2)[1];
        $propias = Cifra::where(['centro_id' => $this->centro->id, 'reporte' => 'historia.produccion', 'periodo' => $mes])->sole()->datos['totales']['total'];
        $this->assertGreaterThan(0, $propias);

        $this->comoCentral();

        // El responsable municipal: su municipio (dos centros con datos, uno sin), aunque pida otro.
        $this->actingAs(User::where('usuario', 'municipio')->sole());
        $respuesta = $this->get(route('consolidado.show', ['reporte' => 'historia.produccion', 'periodo' => $mes, 'departamento' => 'SC']))
            ->assertOk()->assertSee('Municipio de La Paz')->assertSee('Centro Vecino')->assertSee('Centro Callado')->assertDontSee('Centro Lejano');
        $this->assertSame(2 * $propias, $respuesta->viewData('total')['totales']['total']);
        $faltan = $respuesta->viewData('faltan')->pluck('id')->all();
        $this->assertContains($sinDatos->id, $faltan);
        $this->assertEmpty(array_intersect([$this->centro->id, $vecino->id, $lejano->id], $faltan));

        $this->get(route('consolidado.index'))->assertOk()->assertSee('Centro Callado')->assertSee('Sin datos');
        foreach (['historia.morbilidad', 'historia.vigilancia', 'farmacia.movimiento'] as $reporte) {
            $this->get(route('consolidado.show', $reporte))->assertOk();
        }

        // El administrador central: todos, o el departamento que elija.
        $this->actingAs(User::where('usuario', 'admin')->sole());
        $this->assertSame(3 * $propias, $this->get(route('consolidado.show', ['reporte' => 'historia.produccion', 'periodo' => $mes]))->viewData('total')['totales']['total']);
        $this->assertSame($propias, $this->get(route('consolidado.show', ['reporte' => 'historia.produccion', 'periodo' => $mes, 'departamento' => 'SC']))->viewData('total')['totales']['total']);
        $this->get(route('consolidado.index', ['departamento' => 'LP', 'municipio' => 'La Paz']))->assertOk();
        $this->get(route('consolidado.show', 'no.existe'))->assertNotFound();
    }

    public function test_acceso_al_consolidado(): void
    {
        // En el centro (modo local) no existe.
        $this->actingAs(User::where('usuario', 'admin.centro')->sole())->get(route('consolidado.index'))->assertNotFound();

        $this->comoCentral();
        $this->get(route('consolidado.index'))->assertForbidden();

        $sinAmbito = $this->usuarioCon(Rol::Municipio)->fresh();
        $this->actingAs($sinAmbito)->get(route('consolidado.index'))->assertForbidden();

        $this->actingAs(User::where('usuario', 'municipio')->sole())->get(route('inicio'))->assertOk()->assertSee(route('consolidado.index'));
    }

    public function test_el_administrador_central_crea_al_responsable_municipal(): void
    {
        $this->actingAs(User::where('usuario', 'admin')->sole());
        $datos = ['name' => 'Ana Quispe', 'usuario' => 'ana.municipio', 'password' => 'clave12345', 'password_confirmation' => 'clave12345', 'roles' => ['municipio'], 'activo' => 1];

        $this->post(route('usuarios.store'), $datos)->assertSessionHasErrors(['ambito_departamento', 'ambito_municipio']);
        $this->post(route('usuarios.store'), array_merge($datos, ['roles' => ['municipio', 'medico'], 'centro_id' => $this->centro->id]))->assertSessionHasErrors('roles');

        $this->post(route('usuarios.store'), ['ambito_departamento' => 'LP', 'ambito_municipio' => ' La Paz ', 'centro_id' => $this->centro->id] + $datos)
            ->assertSessionHasNoErrors();
        $cuenta = User::where('usuario', 'ana.municipio')->sole();
        $this->assertSame(['LP', 'La Paz', null], [$cuenta->ambito_departamento, $cuenta->ambito_municipio, $cuenta->centro_id]);

        // El administrador de un centro no puede dar ese rol.
        $this->actingAs(User::where('usuario', 'admin.centro')->sole())
            ->post(route('usuarios.store'), ['ambito_departamento' => 'LP', 'ambito_municipio' => 'La Paz'] + array_merge($datos, ['usuario' => 'otro']))
            ->assertSessionHasErrors('roles.0');
    }

    public function test_suma_de_cifras(): void
    {
        $a = ['totales' => ['total' => 2], 'causas' => ['J00' => ['descripcion' => 'Resfrío', 'total' => 1, 'matriz' => ['1' => ['F' => 1, 'M' => 0]]]], 'codigo' => null];
        $b = ['totales' => ['total' => 3], 'causas' => ['J00' => ['descripcion' => 'Resfrío', 'total' => 2, 'matriz' => ['1' => ['F' => 0, 'M' => 2]]], 'A09' => ['descripcion' => 'Diarrea', 'total' => 1]], 'codigo' => 'X1'];

        $this->assertSame([
            'totales' => ['total' => 5],
            'causas' => ['J00' => ['descripcion' => 'Resfrío', 'total' => 3, 'matriz' => ['1' => ['F' => 1, 'M' => 2]]], 'A09' => ['descripcion' => 'Diarrea', 'total' => 1]],
            'codigo' => 'X1',
        ], Consolidador::sumar($a, $b));
    }

    /** Simula que otro centro mandó las mismas cifras que CS-001. */
    private function copiarCifras(Centro $otro): void
    {
        foreach (Cifra::where('centro_id', $this->centro->id)->get() as $cifra) {
            Cifra::create(['centro_id' => $otro->id, 'reporte' => $cifra->reporte, 'periodo' => $cifra->periodo, 'datos' => $cifra->datos, 'generado_en' => now()]);
        }
    }

    /** Los mismos datos, vistos desde el servidor central (como si ya hubieran sincronizado). */
    private function comoCentral(): void
    {
        config(['salud.modo' => 'central', 'salud.centro' => null]);
    }
}
