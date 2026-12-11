<?php

namespace Modulos\HistoriaClinica\Tests\Feature;

use App\Enums\Profesion;
use App\Enums\Rol;
use App\Enums\Sexo;
use App\Events\RecetaEmitida;
use App\Models\Centro;
use App\Models\Paciente;
use App\Models\Personal;
use App\Models\User;
use App\Support\Periodo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Modulos\HistoriaClinica\Enums\ProcedimientoEnfermeria;
use Modulos\HistoriaClinica\Models\AtencionEnfermeria;
use Modulos\HistoriaClinica\Services\ReporteEnfermeria;
use Tests\TestCase;

/**
 * Etapa 18: atención de enfermería (registro, corrección el mismo día, aclaraciones, receta
 * interna hacia Farmacia y reporte).
 */
class AtencionEnfermeriaTest extends TestCase
{
    use RefreshDatabase;

    private Centro $centro;

    private User $enfermera;

    private Personal $personal;

    private Paciente $paciente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->centro = Centro::factory()->create();
        $this->enfermera = $this->usuarioCon(Rol::Enfermeria, $this->centro);
        $this->personal = Personal::factory()->create([
            'centro_id' => $this->centro->id, 'user_id' => $this->enfermera->id, 'profesion' => Profesion::Enfermeria,
        ]);
        $this->paciente = Paciente::factory()->create(['sexo' => Sexo::Femenino, 'fecha_nacimiento' => now()->subYears(30)]);
    }

    private function registrar(array $datos = []): AtencionEnfermeria
    {
        $antes = AtencionEnfermeria::pluck('id')->all();

        $this->actingAs($this->enfermera)
            ->post(route('historia.enfermeria.store', $this->paciente), [
                'motivo' => 'Herida en el antebrazo.',
                'procedimientos' => ['curacion'],
                'presion_sistolica' => 120, 'presion_diastolica' => 80,
                'observaciones' => 'Herida limpia.',
                ...$datos,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        // La nueva (created_at guarda solo segundos: no sirve para ordenar dos del mismo segundo).
        return AtencionEnfermeria::whereNotIn('id', $antes)->sole();
    }

    public function test_registra_la_atencion_con_sus_procedimientos_y_textos_cifrados(): void
    {
        Event::fake([RecetaEmitida::class]);

        $atencion = $this->registrar(['procedimientos' => ['curacion', 'educacion', 'curacion']]);

        $this->assertTrue($atencion->primera_vez);
        $this->assertSame($this->personal->id, $atencion->personal_id);
        $this->assertEqualsCanonicalizing([ProcedimientoEnfermeria::Curacion, ProcedimientoEnfermeria::Educacion], $atencion->tipos());
        $this->assertSame(120, $atencion->presion_sistolica);
        $this->assertNull($atencion->receta_emitida_en);
        Event::assertNotDispatched(RecetaEmitida::class);

        // Motivo y observaciones no quedan legibles en la base.
        $fila = DB::table('hcl_atenciones_enfermeria')->where('id', $atencion->id)->first();
        $this->assertStringNotContainsString('Herida', $fila->motivo);
        $this->assertStringNotContainsString('Herida', $fila->observaciones);

        $this->get(route('historia.enfermeria.show', $atencion))->assertOk()->assertSee('Curación')->assertSee('Herida limpia.');
        $this->get(route('historia.paciente', $this->paciente))->assertOk()->assertSee('Atenciones de enfermería');

        // La segunda del año ya no es nueva.
        $this->assertFalse($this->registrar()->primera_vez);
    }

    public function test_exige_un_procedimiento_del_catalogo(): void
    {
        $this->actingAs($this->enfermera);

        $this->post(route('historia.enfermeria.store', $this->paciente), ['motivo' => 'x'])->assertSessionHasErrors('procedimientos');
        $this->post(route('historia.enfermeria.store', $this->paciente), ['procedimientos' => ['cirugia']])->assertSessionHasErrors('procedimientos.0');
        $this->assertSame(0, AtencionEnfermeria::count());
    }

    public function test_los_medicamentos_de_farmacia_salen_como_receta_una_sola_vez(): void
    {
        Event::fake([RecetaEmitida::class]);

        $atencion = $this->registrar([
            'procedimientos' => ['inyectable'],
            'medicamentos' => [
                ['medicamento' => 'Diclofenaco 75 mg/3 ml', 'cantidad' => 1, 'indicaciones' => '75 mg IM'],
                ['medicamento' => '', 'cantidad' => null, 'indicaciones' => null],
            ],
            'pedir_farmacia' => '1',
        ]);

        $this->assertNotNull($atencion->receta_emitida_en);
        $this->assertCount(1, $atencion->medicamentos);
        Event::assertDispatchedTimes(RecetaEmitida::class, 1);
        Event::assertDispatched(RecetaEmitida::class, fn (RecetaEmitida $e) => $e->recetaId === $atencion->id
            && $e->centroId === $this->centro->id && $e->personalId === $this->personal->id
            && $e->items[0]['medicamento'] === 'Diclofenaco 75 mg/3 ml' && $e->items[0]['indicaciones'] === '75 mg IM');

        // Corregirla no vuelve a pedir los medicamentos ni los cambia.
        $this->put(route('historia.enfermeria.update', $atencion), [
            'procedimientos' => ['inyectable', 'control_presion'], 'medicamentos' => [['medicamento' => 'Otro']],
        ])->assertSessionHasNoErrors();
        Event::assertDispatchedTimes(RecetaEmitida::class, 1);
        $this->assertSame(['Diclofenaco 75 mg/3 ml'], $atencion->medicamentos()->pluck('medicamento')->all());

        // Si el paciente trajo el medicamento, no se pide a la farmacia.
        $propia = $this->registrar(['procedimientos' => ['inyectable'], 'medicamentos' => [['medicamento' => 'Ceftriaxona 1 g']], 'pedir_farmacia' => '0']);
        $this->assertNull($propia->receta_emitida_en);
        Event::assertDispatchedTimes(RecetaEmitida::class, 1);
    }

    public function test_la_farmacia_recibe_la_receta_interna(): void
    {
        $atencion = $this->registrar([
            'procedimientos' => ['inyectable'],
            'medicamentos' => [['medicamento' => 'Diclofenaco 75 mg/3 ml', 'cantidad' => 1]],
            'pedir_farmacia' => '1',
        ]);

        $this->assertDatabaseHas('far_recetas', ['receta_origen_id' => $atencion->id, 'paciente_id' => $this->paciente->id, 'prescriptor_id' => $this->personal->id]);
    }

    public function test_su_autora_la_corrige_hoy_y_despues_solo_la_aclara(): void
    {
        $atencion = $this->registrar();

        $this->get(route('historia.enfermeria.edit', $atencion))->assertOk();
        $this->put(route('historia.enfermeria.update', $atencion), [
            'motivo' => 'Herida en la mano.', 'procedimientos' => ['curacion', 'retiro_puntos'],
        ])->assertRedirect(route('historia.enfermeria.show', $atencion));
        $atencion->refresh();
        $this->assertSame('Herida en la mano.', $atencion->motivo);
        $this->assertNull($atencion->presion_sistolica); // lo que no se envía se borra, como en el formulario
        $this->assertCount(2, $atencion->tipos());

        // Hoy no se aclara: se corrige.
        $this->post(route('historia.enfermeria.aclarar', $atencion), ['texto' => 'x'])->assertForbidden();

        // Otra enfermera del centro la ve, pero no la corrige.
        $otra = $this->usuarioCon(Rol::Enfermeria, $this->centro);
        Personal::factory()->create(['centro_id' => $this->centro->id, 'user_id' => $otra->id]);
        $this->actingAs($otra)->get(route('historia.enfermeria.show', $atencion))->assertOk()->assertDontSee('Corregir');
        $this->get(route('historia.enfermeria.edit', $atencion))->assertForbidden();

        // Al día siguiente queda cerrada.
        $this->travel(1)->days();
        $this->actingAs($this->enfermera)->get(route('historia.enfermeria.edit', $atencion))->assertForbidden();
        $this->put(route('historia.enfermeria.update', $atencion), ['procedimientos' => ['otro']])->assertSessionHasErrors('motivo');
        $this->post(route('historia.enfermeria.aclarar', $atencion), ['texto' => 'Se aplicó también vendaje.'])
            ->assertRedirect(route('historia.enfermeria.show', $atencion));
        $this->assertSame('Se aplicó también vendaje.', $atencion->aclaraciones()->sole()->texto);
        $this->actingAs($otra)->post(route('historia.enfermeria.aclarar', $atencion), ['texto' => 'x'])->assertSessionHasErrors('texto');
    }

    public function test_solo_el_personal_de_salud_del_centro(): void
    {
        $atencion = $this->registrar();

        // El médico del centro la ve en la historia; la ventanilla y otro centro, no.
        $medico = $this->usuarioCon(Rol::Medico, $this->centro);
        Personal::factory()->create(['centro_id' => $this->centro->id, 'user_id' => $medico->id]);
        $this->actingAs($medico)->get(route('historia.enfermeria.show', $atencion))->assertOk();

        $this->actingAs($this->usuarioCon(Rol::Admision, $this->centro))->get(route('historia.enfermeria.show', $atencion))->assertForbidden();

        $otroCentro = Centro::factory()->create();
        $ajena = $this->usuarioCon(Rol::Enfermeria, $otroCentro);
        Personal::factory()->create(['centro_id' => $otroCentro->id, 'user_id' => $ajena->id]);
        $this->actingAs($ajena)->get(route('historia.enfermeria.show', $atencion))->assertForbidden();
    }

    public function test_reporte_por_edad_sexo_y_procedimiento(): void
    {
        $this->registrar(['procedimientos' => ['curacion', 'inyectable']]);
        $this->registrar(['procedimientos' => ['curacion']]);
        $nino = Paciente::factory()->create(['sexo' => Sexo::Masculino, 'fecha_nacimiento' => now()->subYears(3)]);
        $this->paciente = $nino;
        $this->registrar(['procedimientos' => ['nebulizacion']]);

        $cifras = app(ReporteEnfermeria::class)->cifras($this->centro->id, Periodo::entre(today()->startOfMonth()->toDateString(), today()->toDateString()));

        $this->assertSame(['nuevas' => 2, 'repetidas' => 1, 'total' => 3, 'con_receta' => 0], $cifras['totales']);
        $this->assertSame(1, $cifras['nuevas']['20']['F']);
        $this->assertSame(1, $cifras['repetidas']['20']['F']);
        $this->assertSame(1, $cifras['nuevas']['1']['M']);
        $this->assertSame(2, $cifras['procedimientos']['curacion']);
        $this->assertSame(1, $cifras['procedimientos']['nebulizacion']);
        $this->assertSame(0, $cifras['procedimientos']['toma_muestra']);

        $this->get(route('historia.reportes.enfermeria'))->assertOk()->assertSee('Nebulización');
        $this->get(route('historia.reportes.enfermeria', ['formato' => 'csv']))->assertOk();
    }
}
