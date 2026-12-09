<?php

namespace Modulos\Citas\Tests\Feature;

use App\Enums\Departamento;
use App\Enums\Rol;
use App\Models\Centro;
use App\Models\CentroServicio;
use App\Models\Personal;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modulos\Citas\Enums\CanalCupo;
use Modulos\Citas\Enums\EstadoCupo;
use Modulos\Citas\Models\Bloqueo;
use Modulos\Citas\Models\Cupo;
use Modulos\Citas\Models\Feriado;
use Modulos\Citas\Models\Horario;
use Modulos\Citas\Services\GeneradorCupos;
use Modulos\Citas\Services\LiberadorCupos;
use Tests\TestCase;

/**
 * Generación de la agenda, feriados, ausencias y liberación de cupos.
 * Fecha fija: lunes 4 de enero de 2027, 06:00 (antes de la hora de corte 07:00).
 */
class AgendaTest extends TestCase
{
    use RefreshDatabase;

    private Centro $centro;

    private Horario $horario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2027-01-04 06:00'));
        config(['citas.hora_corte' => '07:00']);

        $this->centro = Centro::factory()->create(['departamento' => Departamento::LaPaz]);

        // Lunes y miércoles 08:00–12:00, 20 min: 4 en línea, 6 presenciales, 2 de prioridad.
        $this->horario = Horario::factory()->create(['centro_id' => $this->centro->id, 'dia_semana' => 1, 'vigente_desde' => '2027-01-01']);
        Horario::factory()->create([
            'centro_id' => $this->centro->id,
            'personal_id' => $this->horario->personal_id,
            'servicio_id' => $this->horario->servicio_id,
            'consultorio_id' => $this->horario->consultorio_id,
            'dia_semana' => 3,
            'vigente_desde' => '2027-01-01',
        ]);
    }

    private function generar(int $dias = 7): int
    {
        return app(GeneradorCupos::class)->generar($this->centro, today(), $dias);
    }

    /**
     * Criterio de "terminado" de la Etapa 2: se generan los cupos de una semana.
     */
    public function test_genera_los_cupos_de_una_semana(): void
    {
        $this->assertSame(24, $this->generar());

        $porDia = Cupo::selectRaw('fecha, COUNT(*) total')->groupBy('fecha')->pluck('total', 'fecha')
            ->mapWithKeys(fn ($total, $fecha) => [substr($fecha, 0, 10) => $total])->all();
        $this->assertSame(['2027-01-04' => 12, '2027-01-06' => 12], $porDia);

        $lunes = Cupo::whereDate('fecha', '2027-01-04')->orderBy('hora')->get();
        $this->assertSame('08:00:00', $lunes->first()->hora);
        $this->assertSame('11:40:00', $lunes->last()->hora);
        $this->assertSame(4, $lunes->where('canal', CanalCupo::Online)->count());
        $this->assertSame(6, $lunes->where('canal', CanalCupo::Presencial)->count());
        $this->assertSame(2, $lunes->where('canal', CanalCupo::Prioridad)->count());
        $this->assertTrue($lunes->every(fn (Cupo $c) => $c->estado === EstadoCupo::Libre));
    }

    public function test_generar_dos_veces_no_duplica_y_los_ids_son_deterministas(): void
    {
        $this->generar();
        $ids = Cupo::orderBy('id')->pluck('id')->all();

        $this->assertSame(0, $this->generar());

        // Si se borran y se generan de nuevo, salen los mismos ids (como en el central).
        Cupo::query()->delete();
        $this->generar();
        $this->assertSame($ids, Cupo::orderBy('id')->pluck('id')->all());
    }

    public function test_respeta_la_vigencia_del_horario(): void
    {
        $this->horario->update(['vigente_hasta' => '2027-01-10']);

        $this->generar(14);

        $this->assertFalse(Cupo::where('horario_id', $this->horario->id)->whereDate('fecha', '2027-01-11')->exists());
        $this->assertTrue(Cupo::where('horario_id', $this->horario->id)->whereDate('fecha', '2027-01-04')->exists());
    }

    public function test_un_feriado_nacional_bloquea_los_cupos_y_uno_de_otro_departamento_no(): void
    {
        Feriado::create(['fecha' => '2027-01-04', 'descripcion' => 'Prueba nacional']);
        Feriado::create(['fecha' => '2027-01-06', 'descripcion' => 'Aniversario de otro lado', 'departamento' => 'SC']);

        $this->generar();

        $this->assertSame(12, Cupo::whereDate('fecha', '2027-01-04')->where('estado', 'bloqueado')->count());
        $this->assertSame(0, Cupo::whereDate('fecha', '2027-01-06')->where('estado', 'bloqueado')->count());
    }

    public function test_una_ausencia_bloquea_solo_sus_horas_y_al_borrarla_se_liberan(): void
    {
        $this->generar();
        $admin = $this->usuarioCon(Rol::AdminCentro, $this->centro);

        // Ausente el lunes de 10:00 a 12:00: 6 cupos (10:00, 10:20 … 11:40).
        $this->actingAs($admin)->post(route('citas.bloqueos.store'), [
            'personal_id' => $this->horario->personal_id,
            'desde' => '2027-01-04 10:00',
            'hasta' => '2027-01-04 12:00',
            'motivo' => 'Capacitación',
        ])->assertSessionHasNoErrors();

        $this->assertSame(6, Cupo::where('estado', 'bloqueado')->count());
        $this->assertSame(EstadoCupo::Libre, Cupo::whereTime('hora', '09:40:00')->whereDate('fecha', '2027-01-04')->sole()->estado);

        $this->delete(route('citas.bloqueos.destroy', Bloqueo::sole()));
        $this->assertSame(0, Cupo::where('estado', 'bloqueado')->count());
    }

    public function test_un_feriado_cargado_despues_bloquea_los_cupos_ya_generados(): void
    {
        $this->generar();

        $this->actingAs($this->usuarioCon(Rol::AdminCentral))
            ->post(route('citas.feriados.store'), ['fecha' => '2027-01-06', 'descripcion' => 'Feriado por decreto', 'departamento' => 'LP'])
            ->assertSessionHasNoErrors();

        $this->assertSame(12, Cupo::whereDate('fecha', '2027-01-06')->where('estado', 'bloqueado')->count());
    }

    public function test_no_bloquea_cupos_reservados(): void
    {
        $this->generar();
        Cupo::whereDate('fecha', '2027-01-04')->whereTime('hora', '08:00:00')->update(['estado' => 'reservado']);

        Feriado::create(['fecha' => '2027-01-04', 'descripcion' => 'Feriado']);
        $this->generar();

        $this->assertSame(EstadoCupo::Reservado, Cupo::whereDate('fecha', '2027-01-04')->whereTime('hora', '08:00:00')->sole()->estado);
        $this->assertSame(11, Cupo::whereDate('fecha', '2027-01-04')->where('estado', 'bloqueado')->count());
    }

    public function test_la_liberacion_espera_la_hora_de_corte(): void
    {
        $this->generar();
        $liberador = app(LiberadorCupos::class);

        // 06:00: todavía no.
        $this->assertSame(0, $liberador->liberar());

        // 07:00: los 4 en línea libres de hoy pasan a presencial; los del miércoles no.
        $this->travelTo(CarbonImmutable::parse('2027-01-04 07:00'));
        $this->assertSame(4, $liberador->liberar());

        $hoy = Cupo::whereDate('fecha', '2027-01-04')->get();
        $this->assertSame(0, $hoy->where('canal', CanalCupo::Online)->count());
        $this->assertSame(10, $hoy->where('canal', CanalCupo::Presencial)->count());
        $this->assertSame(4, $hoy->whereNotNull('liberado_en')->count());
        $this->assertSame(4, Cupo::whereDate('fecha', '2027-01-06')->where('canal', 'online')->count());
    }

    public function test_la_liberacion_no_toca_cupos_reservados_ni_bloqueados(): void
    {
        $this->generar();
        $online = Cupo::whereDate('fecha', '2027-01-04')->where('canal', 'online')->orderBy('hora')->get();
        $online[0]->update(['estado' => EstadoCupo::Reservado]);
        $online[1]->update(['estado' => EstadoCupo::Bloqueado]);

        $this->travelTo(CarbonImmutable::parse('2027-01-04 09:00'));
        $this->assertSame(2, app(LiberadorCupos::class)->liberar());

        $this->assertSame(CanalCupo::Online, $online[0]->fresh()->canal);
        $this->assertSame(CanalCupo::Online, $online[1]->fresh()->canal);
    }

    public function test_el_comando_genera_y_el_de_liberar_funciona(): void
    {
        // En modo local el comando genera solo el centro de SALUD_CENTRO (CS-TEST).
        $this->centro->update(['codigo' => 'CS-TEST']);

        $this->artisan('salud:generar-cupos', ['--dias' => 7])
            ->expectsOutputToContain('CS-TEST: 24 cupos nuevos')
            ->assertSuccessful();

        $this->travelTo(CarbonImmutable::parse('2027-01-04 08:00'));
        $this->artisan('salud:liberar-cupos')->expectsOutputToContain('4 cupos en línea pasaron a presencial')->assertSuccessful();
    }

    public function test_editar_un_horario_rehace_sus_cupos_futuros_y_conserva_los_reservados(): void
    {
        $this->generar();
        Cupo::whereDate('fecha', '2027-01-04')->whereTime('hora', '08:00:00')->update(['estado' => 'reservado']);

        $admin = $this->usuarioCon(Rol::AdminCentro, $this->centro);
        CentroServicio::create(['centro_id' => $this->centro->id, 'servicio_id' => $this->horario->servicio_id, 'prefijo_turno' => 'A', 'activo' => true]);

        // Ahora 08:00–10:00 con 6 cupos (0 en línea).
        $this->actingAs($admin)->put(route('citas.horarios.update', $this->horario), [
            'personal_id' => $this->horario->personal_id,
            'servicio_id' => $this->horario->servicio_id,
            'consultorio_id' => $this->horario->consultorio_id,
            'dia_semana' => 1,
            'hora_inicio' => '08:00',
            'hora_fin' => '10:00',
            'duracion_min' => 20,
            'cupos_online' => 0,
            'cupos_presencial' => 6,
            'cupos_prioridad' => 0,
            'vigente_desde' => '2027-01-01',
        ])->assertSessionHasNoErrors();

        $lunes = Cupo::where('horario_id', $this->horario->id)->whereDate('fecha', '2027-01-04')->orderBy('hora')->get();
        $this->assertSame(6, $lunes->count());
        $this->assertSame('09:40:00', $lunes->last()->hora);
        $this->assertSame(EstadoCupo::Reservado, $lunes->first()->estado);
    }

    public function test_la_agenda_se_ve_con_su_resumen(): void
    {
        $this->generar();
        $ventanilla = $this->usuarioCon(Rol::Admision, $this->centro);

        $this->actingAs($ventanilla)
            ->get(route('citas.agenda.index', ['fecha' => '2027-01-04']))
            ->assertOk()
            ->assertSee('08:00')
            ->assertSee('11:40')
            ->assertSee($this->horario->personal->nombre_completo)
            ->assertDontSee('Generar agenda');
    }

    public function test_quien_puede_usar_cada_pantalla(): void
    {
        $this->actingAs($this->usuarioCon(Rol::Pantalla, $this->centro))->get(route('citas.agenda.index'))->assertForbidden();
        $this->actingAs($this->usuarioCon(Rol::Medico, $this->centro))->get(route('citas.agenda.index'))->assertOk();
        $this->actingAs($this->usuarioCon(Rol::Admision, $this->centro))->get(route('citas.bloqueos.index'))->assertForbidden();
        $this->actingAs($this->usuarioCon(Rol::AdminCentro, $this->centro))->get(route('citas.feriados.create'))->assertForbidden();
        $this->actingAs($this->usuarioCon(Rol::AdminCentro, $this->centro))->get(route('citas.feriados.index'))->assertOk();
    }

    public function test_no_se_registra_una_ausencia_de_personal_de_otro_centro(): void
    {
        $ajeno = Personal::factory()->create();

        $this->actingAs($this->usuarioCon(Rol::AdminCentro, $this->centro))
            ->post(route('citas.bloqueos.store'), [
                'personal_id' => $ajeno->id, 'desde' => '2027-01-04 08:00', 'hasta' => '2027-01-05 08:00', 'motivo' => 'x',
            ])->assertSessionHasErrors(['personal_id' => 'El profesional no pertenece a este centro.']);
    }
}
