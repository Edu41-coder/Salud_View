<?php

namespace Modulos\HistoriaClinica\Tests\Feature;

use App\Enums\Rol;
use App\Events\CitaAtendida;
use App\Events\RecetaEmitida;
use App\Models\Auditoria;
use App\Models\Centro;
use App\Models\Paciente;
use App\Models\Personal;
use App\Models\User;
use App\Support\Salud;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use LogicException;
use Modulos\HistoriaClinica\database\seeders\Cie10Seeder;
use Modulos\HistoriaClinica\Enums\EstadoConsulta;
use Modulos\HistoriaClinica\Models\Cie10;
use Modulos\HistoriaClinica\Models\Consulta;
use Modulos\HistoriaClinica\Services\RegistroConsultas;
use Tests\TestCase;

/**
 * Etapa 8: historia clínica. Consultas cifradas, cierre inmutable, acceso solo de los
 * profesionales del centro, auditoría de cada lectura y vínculo con el consultorio de Citas.
 */
class HistoriaClinicaTest extends TestCase
{
    use RefreshDatabase;

    private Centro $centro;

    private User $medico;

    private Personal $profesional;

    private Paciente $paciente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(Cie10Seeder::class);
        $this->centro = Centro::factory()->create(['codigo' => Salud::centro()]);
        [$this->medico, $this->profesional] = $this->medicoDe($this->centro);
        $this->paciente = Paciente::factory()->create(['centro_registro_id' => $this->centro->id]);
    }

    public function test_el_medico_escribe_guarda_y_cierra_una_consulta_cifrada(): void
    {
        Event::fake([RecetaEmitida::class]);
        $this->actingAs($this->medico);

        $this->post(route('historia.consultas.store', $this->paciente))->assertRedirect();
        $consulta = Consulta::sole();
        $this->assertTrue($consulta->primera_vez);
        $this->assertSame(EstadoConsulta::Borrador, $consulta->estado);

        $this->put(route('historia.consultas.update', $consulta), $this->datos(['accion' => 'cerrar']))
            ->assertRedirect(route('historia.consultas.show', $consulta));

        $consulta->refresh();
        $this->assertSame(EstadoConsulta::Cerrada, $consulta->estado);
        $this->assertNotNull($consulta->cerrada_en);
        $this->assertSame('Dolor de garganta y fiebre', $consulta->motivo);
        $this->assertSame(23.4, $consulta->imc);
        $this->assertSame(['J02.9', 'R50.9'], $consulta->diagnosticos()->pluck('cie10_codigo')->all());
        $this->assertSame('R50.9', $consulta->diagnosticos()->where('principal', true)->value('cie10_codigo'));

        // En la base, los textos clínicos están cifrados.
        $fila = DB::table('hcl_consultas')->where('id', $consulta->id)->first();
        $this->assertStringNotContainsString('garganta', $fila->motivo);
        $this->assertStringNotContainsString('cada 8 horas', DB::table('hcl_receta_items')->value('indicaciones'));

        Event::assertDispatched(RecetaEmitida::class, fn (RecetaEmitida $e) => $e->consultaId === $consulta->id && $e->pacienteId === $this->paciente->id);

        $this->get(route('historia.consultas.show', $consulta))->assertOk()->assertSee('Dolor de garganta y fiebre')->assertSee('Paracetamol 500 mg');
        $this->get(route('historia.consultas.receta', $consulta))->assertOk()->assertSee('Paracetamol 500 mg')->assertSee($this->paciente->nombre_completo);
    }

    public function test_para_cerrar_hacen_falta_el_motivo_y_un_diagnostico(): void
    {
        $this->actingAs($this->medico)->post(route('historia.consultas.store', $this->paciente));
        $consulta = Consulta::sole();

        $this->put(route('historia.consultas.update', $consulta), ['accion' => 'cerrar', 'enfermedad_actual' => 'Tos'])
            ->assertSessionHasErrors(['motivo', 'diagnosticos']);

        $consulta->refresh();
        $this->assertSame(EstadoConsulta::Borrador, $consulta->estado);
        $this->assertSame('Tos', $consulta->enfermedad_actual); // el borrador se guardó igual

        // Un código que no está en el catálogo no se acepta.
        $this->put(route('historia.consultas.update', $consulta), ['accion' => 'guardar', 'diagnosticos' => [['codigo' => 'Q99.9', 'tipo' => 'presuntivo']]])
            ->assertSessionHasErrors('diagnosticos.0.codigo');
    }

    public function test_una_consulta_cerrada_no_cambia_y_solo_su_autor_la_aclara(): void
    {
        $consulta = $this->consultaCerrada();
        [$colega] = $this->medicoDe($this->centro);

        $this->actingAs($this->medico)->get(route('historia.consultas.edit', $consulta))->assertForbidden();
        $this->put(route('historia.consultas.update', $consulta), $this->datos(['accion' => 'guardar']))->assertForbidden();
        $this->delete(route('historia.consultas.destroy', $consulta))->assertForbidden();

        $this->expectException(LogicException::class);
        try {
            $consulta->update(['motivo' => 'Otro']);
        } finally {
            $this->post(route('historia.consultas.aclarar', $consulta), ['texto' => 'La fiebre empezó hace 3 días, no 2.'])
                ->assertRedirect(route('historia.consultas.show', $consulta));
            $this->assertSame('La fiebre empezó hace 3 días, no 2.', $consulta->aclaraciones()->sole()->texto);

            // El colega la lee, pero no la aclara.
            $this->actingAs($colega)->get(route('historia.consultas.show', $consulta))->assertOk()->assertSee('La fiebre empezó hace 3 días');
            $this->post(route('historia.consultas.aclarar', $consulta), ['texto' => 'x'])->assertForbidden();
        }
    }

    public function test_solo_los_profesionales_del_centro_acceden_a_la_historia(): void
    {
        $consulta = $this->consultaCerrada();
        $borrador = app(RegistroConsultas::class)->abrir(Paciente::factory()->create(), $this->profesional);

        foreach ([Rol::Admision, Rol::AdminCentro, Rol::Pantalla] as $rol) {
            $this->actingAs($this->usuarioCon($rol, $this->centro));
            $this->get(route('historia.inicio'))->assertForbidden();
            $this->get(route('historia.paciente', $this->paciente))->assertForbidden();
            $this->get(route('historia.consultas.show', $consulta))->assertForbidden();
            $this->get(route('historia.cie10', ['q' => 'faringitis']))->assertForbidden();
        }

        // Médico sin ficha de personal en el centro.
        $this->actingAs($this->usuarioCon(Rol::Medico, $this->centro))->get(route('historia.inicio'))->assertForbidden();

        // Médico de otro centro.
        [$deOtroCentro] = $this->medicoDe(Centro::factory()->create());
        $this->actingAs($deOtroCentro)->get(route('historia.consultas.show', $consulta))->assertForbidden();

        // Un colega del mismo centro ve las consultas cerradas, pero no los borradores ajenos.
        [$colega] = $this->medicoDe($this->centro);
        $this->actingAs($colega)->get(route('historia.consultas.show', $consulta))->assertOk();
        $this->get(route('historia.consultas.show', $borrador))->assertForbidden();
        $this->get(route('historia.consultas.edit', $borrador))->assertForbidden();
        $this->get(route('historia.paciente', $borrador->paciente_id))->assertOk()->assertDontSee(route('historia.consultas.edit', $borrador));
    }

    public function test_cada_lectura_de_la_historia_queda_en_la_auditoria_sin_datos_clinicos(): void
    {
        $consulta = $this->consultaCerrada();

        $this->actingAs($this->medico)->get(route('historia.paciente', $this->paciente))->assertOk()->assertSee('Dolor de garganta');
        $this->get(route('historia.consultas.show', $consulta))->assertOk();
        $this->get(route('historia.consultas.receta', $consulta))->assertOk();

        foreach (['ver-historia' => 'pacientes', 'ver' => 'hcl_consultas', 'imprimir-receta' => 'hcl_consultas'] as $accion => $entidad) {
            $this->assertTrue(Auditoria::where(['accion' => $accion, 'entidad' => $entidad, 'user_id' => $this->medico->id])->exists(), $accion);
        }

        $bitacora = Auditoria::all()->toJson();
        $this->assertStringNotContainsString('garganta', $bitacora);
        $this->assertStringNotContainsString('Paracetamol', $bitacora);
    }

    public function test_al_terminar_la_atencion_en_el_consultorio_queda_vinculada_o_pendiente(): void
    {
        $registro = app(RegistroConsultas::class);
        $otro = Paciente::factory()->create();

        // Paciente cuya consulta el médico ya escribió: se vincula con la cita.
        $escrita = $registro->abrir($this->paciente, $this->profesional);
        $citaEscrita = (string) Str::uuid7();
        CitaAtendida::dispatch($citaEscrita, $this->paciente->id, $this->profesional->id, $this->centro->id, null);
        $this->assertSame($citaEscrita, $escrita->refresh()->cita_id);

        // Paciente sin nada escrito: queda un borrador pendiente.
        $cita = (string) Str::uuid7();
        CitaAtendida::dispatch($cita, $otro->id, $this->profesional->id, $this->centro->id, null);
        CitaAtendida::dispatch($cita, $otro->id, $this->profesional->id, $this->centro->id, null); // aviso repetido
        $pendiente = Consulta::where('cita_id', $cita)->sole();
        $this->assertSame(EstadoConsulta::Borrador, $pendiente->estado);

        $this->actingAs($this->medico)->get(route('historia.inicio'))->assertOk()
            ->assertSee('Consultas sin cerrar (2)')->assertSee($otro->nombre_completo);

        // «Nueva consulta» para ese paciente hoy abre el mismo borrador.
        $this->post(route('historia.consultas.store', $otro))->assertRedirect(route('historia.consultas.edit', $pendiente));
        $this->assertSame(2, Consulta::count());
    }

    public function test_primera_consulta_del_anio_y_borrador_descartado(): void
    {
        $this->consultaCerrada();
        $this->travel(1)->days();

        $this->actingAs($this->medico)->post(route('historia.consultas.store', $this->paciente));
        $segunda = Consulta::latest('atendida_en')->first();
        $this->assertFalse($segunda->primera_vez);

        $this->delete(route('historia.consultas.destroy', $segunda))->assertRedirect(route('historia.paciente', $this->paciente->id));
        $this->assertSoftDeleted($segunda);
    }

    public function test_antecedentes_con_alergias_destacadas(): void
    {
        $this->actingAs($this->medico)
            ->put(route('historia.antecedentes.update', $this->paciente), ['alergias' => 'Penicilina', 'personales' => 'Asma'])
            ->assertRedirect(route('historia.paciente', $this->paciente));

        $this->assertStringNotContainsString('Penicilina', DB::table('hcl_antecedentes')->value('alergias'));

        $this->post(route('historia.consultas.store', $this->paciente));
        $this->get(route('historia.consultas.edit', Consulta::sole()))->assertOk()->assertSee('Alergias:')->assertSee('Penicilina');
    }

    public function test_busqueda_e_importacion_del_catalogo_cie10(): void
    {
        $this->actingAs($this->medico)->getJson(route('historia.cie10', ['q' => 'faringitis']))
            ->assertOk()->assertJsonFragment(['codigo' => 'J02.9']);
        $this->getJson(route('historia.cie10', ['q' => 'j06']))->assertOk()->assertJsonFragment(['codigo' => 'J06.9']);
        $this->getJson(route('historia.cie10', ['q' => 'j']))->assertOk()->assertExactJson([]);

        // Catálogo oficial en la codificación de Excel, con encabezado, capítulos y códigos sin punto.
        $archivo = tempnam(sys_get_temp_dir(), 'cie');
        file_put_contents($archivo, mb_convert_encoding("Código;Descripción\nA00-B99;Capítulo I\nA000;Cólera debido a Vibrio cholerae 01\nJ02.9;Faringitis aguda (actualizada)\n", 'Windows-1252', 'UTF-8'));

        try {
            $this->artisan('salud:cie10', ['archivo' => $archivo])->assertSuccessful();
        } finally {
            unlink($archivo);
        }

        $this->assertSame('Cólera debido a Vibrio cholerae 01', Cie10::find('A00.0')->descripcion);
        $this->assertSame('Faringitis aguda (actualizada)', Cie10::find('J02.9')->descripcion);
        $this->assertTrue(Cie10::whereKey('I10')->exists()); // nunca borra
    }

    public function test_enlaces_y_menu_solo_para_los_profesionales(): void
    {
        $this->actingAs($this->medico)->get(route('pacientes.show', $this->paciente))->assertOk()
            ->assertSee(route('historia.paciente', $this->paciente));
        $this->get(route('inicio'))->assertSee(route('historia.inicio'));

        $ventanilla = $this->usuarioCon(Rol::Admision, $this->centro);
        $this->actingAs($ventanilla)->get(route('pacientes.show', $this->paciente))->assertOk()
            ->assertDontSee(route('historia.paciente', $this->paciente));
        $this->get(route('inicio'))->assertDontSee(route('historia.inicio'));
    }

    public function test_sin_el_modulo_no_hay_rutas_de_historia(): void
    {
        $this->conEntorno(['SALUD_MODULOS' => 'citas']);

        $this->get('/historia')->assertNotFound();
    }

    /**
     * @return array{0: User, 1: Personal}
     */
    private function medicoDe(Centro $centro): array
    {
        $usuario = $this->usuarioCon(Rol::Medico, $centro);
        $personal = Personal::factory()->create(['centro_id' => $centro->id, 'user_id' => $usuario->id]);

        return [$usuario, $personal];
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function datos(array $extra = []): array
    {
        return $extra + [
            'motivo' => 'Dolor de garganta y fiebre',
            'enfermedad_actual' => 'Desde hace 2 días.',
            'examen_fisico' => 'Faringe congestiva.',
            'plan' => 'Control en 3 días.',
            'presion_sistolica' => 110, 'presion_diastolica' => 70, 'temperatura' => '38.2',
            'peso' => '60', 'talla' => '160',
            'diagnosticos' => [
                ['codigo' => 'j029', 'tipo' => 'definitivo'],
                ['codigo' => 'R50.9', 'tipo' => 'presuntivo'],
                ['codigo' => '', 'tipo' => 'presuntivo'], // fila vacía: se ignora
            ],
            'principal' => 1,
            'prescripciones' => [
                ['medicamento' => 'Paracetamol 500 mg comprimidos', 'cantidad' => 12, 'indicaciones' => '1 cada 8 horas si hay fiebre'],
                ['medicamento' => '', 'cantidad' => '', 'indicaciones' => ''],
            ],
        ];
    }

    private function consultaCerrada(): Consulta
    {
        $this->actingAs($this->medico)->post(route('historia.consultas.store', $this->paciente));
        $consulta = Consulta::where('paciente_id', $this->paciente->id)->sole();
        $this->put(route('historia.consultas.update', $consulta), $this->datos(['accion' => 'cerrar']))->assertSessionHasNoErrors();

        return $consulta->refresh();
    }
}
