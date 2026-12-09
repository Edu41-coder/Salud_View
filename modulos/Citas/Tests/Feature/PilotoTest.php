<?php

namespace Modulos\Citas\Tests\Feature;

use App\Enums\Rol;
use App\Models\Centro;
use App\Models\CentroServicio;
use App\Models\Paciente;
use App\Models\User;
use App\Support\Salud;
use App\Sync\RegistroSync;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modulos\Citas\Enums\CanalCupo;
use Modulos\Citas\Enums\CanalOrigen;
use Modulos\Citas\Enums\EstadoCita;
use Modulos\Citas\Enums\EstadoCupo;
use Modulos\Citas\Models\Cita;
use Modulos\Citas\Models\Cupo;
use Modulos\Citas\Models\Encuesta;
use Modulos\Citas\Models\Horario;
use Modulos\Citas\Services\AtencionTurnos;
use Modulos\Citas\Services\EmisorTurnos;
use Modulos\Citas\Services\GeneradorCupos;
use Modulos\Citas\Services\MetricasCitas;
use Modulos\Citas\Services\ReservadorCitas;
use Tests\TestCase;

/**
 * Etapa 7: indicadores del piloto y encuesta de satisfacción. Lunes 4 de enero de 2027.
 */
class PilotoTest extends TestCase
{
    use RefreshDatabase;

    private Centro $centro;

    private Horario $horario;

    private User $admision;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2027-01-04 07:30'));
        $this->centro = Centro::factory()->create(['codigo' => Salud::centro()]);
        $this->horario = Horario::factory()->create(['centro_id' => $this->centro->id, 'dia_semana' => 1, 'vigente_desde' => '2027-01-01']);
        CentroServicio::create(['centro_id' => $this->centro->id, 'servicio_id' => $this->horario->servicio_id, 'prefijo_turno' => 'A', 'activo' => true]);
        app(GeneradorCupos::class)->generar($this->centro, today(), 8);
        $this->admision = $this->usuarioCon(Rol::Admision, $this->centro);
    }

    /**
     * Un día de atención: tres fichas en ventanilla (esperas de 30, 40 y 50 minutos, una
     * no se presentó al llamado), dos reservas a las que nadie vino, una cancelada y
     * cuatro respuestas a la encuesta.
     */
    private function unDiaDeAtencion(): void
    {
        $emisor = app(EmisorTurnos::class);
        foreach ([0, 10, 10] as $minutos) {
            $this->travel($minutos)->minutes();
            $emisor->emitir(Paciente::factory()->create(), $this->centro, $this->horario->servicio_id, null, $this->admision);
        }

        $reservador = app(ReservadorCitas::class);
        $presenciales = Cupo::where('canal', CanalCupo::Presencial)->where('estado', EstadoCupo::Libre)->whereDate('fecha', today())->orderByDesc('hora')->get();
        $reservador->reservar(Paciente::factory()->create(), $this->centro, $presenciales[0]->id, CanalOrigen::Telefono, null, $this->admision);
        $cancelada = $reservador->reservar(Paciente::factory()->create(), $this->centro, $presenciales[1]->id, CanalOrigen::Telefono, null, $this->admision);
        $reservador->cancelar($cancelada);
        // Reserva en línea bajada del central (a esta hora sus cupos ya pasaron a la ventanilla).
        Cita::create(['cupo_id' => $presenciales[2]->id, 'paciente_id' => Paciente::factory()->create()->id, 'centro_id' => $this->centro->id, 'canal_origen' => CanalOrigen::Web, 'estado' => EstadoCita::Reservada]);

        $atencion = app(AtencionTurnos::class);
        $this->travelTo(CarbonImmutable::parse('2027-01-04 08:00'));
        $atencion->finalizar(tap($atencion->llamarSiguiente($this->horario->personal), fn ($t) => $atencion->iniciarAtencion($t)));
        $this->travelTo(CarbonImmutable::parse('2027-01-04 08:20'));
        $atencion->marcarAusente($atencion->llamarSiguiente($this->horario->personal));
        $this->travelTo(CarbonImmutable::parse('2027-01-04 08:40'));
        $atencion->finalizar(tap($atencion->llamarSiguiente($this->horario->personal), fn ($t) => $atencion->iniciarAtencion($t)));

        foreach ([4, 4, 3, 1] as $puntaje) {
            Encuesta::create(['centro_id' => $this->centro->id, 'fecha' => today(), 'puntaje' => $puntaje]);
        }

        $this->travelTo(CarbonImmutable::parse('2027-01-05 09:00'));
    }

    public function test_los_indicadores_resumen_un_dia_de_atencion(): void
    {
        $this->unDiaDeAtencion();

        $datos = app(MetricasCitas::class)->calcular($this->centro->id, today()->subDay(), today());
        $t = $datos['total'];

        $this->assertSame(3, $t['emitidos']);
        $this->assertSame(2, $t['atendidos']);
        $this->assertSame(1, $t['ausentes']);
        $this->assertSame([40, 40, 50], [$t['espera_media'], $t['espera_mediana'], $t['espera_p90']]);
        $this->assertSame(2, $t['reservas']);           // la cancelada no cuenta
        $this->assertSame(2, $t['inasistencias']);
        $this->assertSame(100.0, $t['tasa_inasistencia']);
        $this->assertSame(4, $t['encuestas']);
        $this->assertSame(75.0, $t['satisfechos']);
        $this->assertSame(['Ventanilla' => 3], $datos['canales']);
        $this->assertCount(1, $datos['dias']);
        $this->assertSame('2027-01-04', $datos['dias'][0]['fecha']);
        $this->assertSame([4 => 2, 3 => 1, 2 => 0, 1 => 1], $datos['encuestas']['por_puntaje']);
    }

    public function test_las_reservas_de_hoy_todavia_no_cuentan_como_inasistencia(): void
    {
        $cupo = Cupo::where('canal', CanalCupo::Presencial)->whereDate('fecha', today())->orderByDesc('hora')->firstOrFail();
        app(ReservadorCitas::class)->reservar(Paciente::factory()->create(), $this->centro, $cupo->id, CanalOrigen::Telefono, null, $this->admision);

        $t = app(MetricasCitas::class)->calcular($this->centro->id, today(), today())['total'];

        $this->assertSame(1, $t['reservas']);
        $this->assertSame(0, $t['inasistencias']);
        $this->assertNull($t['tasa_inasistencia']);
        $this->assertNull($t['espera_mediana']);
    }

    public function test_el_administrador_ve_y_descarga_los_indicadores_de_su_centro(): void
    {
        $this->unDiaDeAtencion();
        $admin = $this->usuarioCon(Rol::AdminCentro, $this->centro);
        $periodo = ['desde' => '2027-01-04', 'hasta' => '2027-01-04'];

        $this->actingAs($admin)->get(route('citas.metricas.index', $periodo))
            ->assertOk()->assertSee('Fichas emitidas')->assertSee('40 min')->assertSee('75,0 %');

        $csv = $this->actingAs($admin)->get(route('citas.metricas.csv', $periodo));
        $csv->assertOk()->assertDownload('metricas-'.$this->centro->codigo.'-2027-01-04-a-2027-01-04.csv');
        $contenido = $csv->streamedContent();
        $this->assertStringStartsWith("\u{FEFF}Fecha;\"Fichas emitidas\";", $contenido);
        $this->assertStringContainsString("\n2027-01-04;3;2;1;40;40;50;2;2;100;4;75\n", $contenido);
        $this->assertStringContainsString("\nTotal;3;", $contenido);

        // Las demás cuentas del centro no ven los indicadores.
        foreach ([Rol::Medico, Rol::Admision, Rol::Pantalla] as $rol) {
            $this->actingAs($this->usuarioCon($rol, $this->centro))->get(route('citas.metricas.index'))->assertForbidden();
        }
    }

    public function test_el_administrador_central_elige_el_centro(): void
    {
        $this->unDiaDeAtencion();
        $central = $this->usuarioCon(Rol::AdminCentral);

        $this->actingAs($central)->get(route('citas.metricas.index'))->assertOk()->assertSee('Elige un centro para ver sus indicadores.');
        $this->actingAs($central)->get(route('citas.metricas.index', ['centro' => $this->centro->id, 'desde' => '2027-01-04', 'hasta' => '2027-01-04']))
            ->assertOk()->assertSee('40 min');
        $this->actingAs($central)->get(route('citas.metricas.csv'))->assertNotFound();
    }

    public function test_la_encuesta_es_anonima_y_se_sincroniza(): void
    {
        $pantalla = $this->usuarioCon(Rol::Pantalla, $this->centro);

        $this->actingAs($pantalla)->get(route('citas.encuesta.index'))->assertOk()->assertSee('¿Cómo fue tu atención hoy?');
        $this->actingAs($pantalla)->post(route('citas.encuesta.store'), ['puntaje' => 4])
            ->assertRedirect(route('citas.encuesta.index'))->assertSessionHas('gracias', true);
        $this->actingAs($pantalla)->post(route('citas.encuesta.store'), ['puntaje' => 9])->assertSessionHasErrors('puntaje');

        $encuesta = Encuesta::sole();
        $this->assertSame(4, $encuesta->puntaje);
        $this->assertSame($this->centro->id, $encuesta->centro_id);
        // Nada de la persona: solo centro, fecha y puntaje.
        $this->assertEqualsCanonicalizing(
            ['id', 'centro_id', 'fecha', 'puntaje', 'origen', 'sincronizado_en', 'created_at', 'updated_at'],
            array_keys($encuesta->fresh()->getAttributes()),
        );
        $this->assertTrue(app(RegistroSync::class)->existe('cit_encuestas'));

        $this->actingAs($this->usuarioCon(Rol::Medico, $this->centro))->get(route('citas.encuesta.index'))->assertForbidden();
    }
}
