<?php

namespace Modulos\Citas\Tests\Feature;

use App\Enums\Rol;
use App\Events\CitaAtendida;
use App\Models\Centro;
use App\Models\CentroServicio;
use App\Models\Paciente;
use App\Models\Personal;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Modulos\Citas\Enums\CanalCupo;
use Modulos\Citas\Enums\EstadoCita;
use Modulos\Citas\Enums\EstadoCupo;
use Modulos\Citas\Enums\EstadoTurno;
use Modulos\Citas\Enums\Prioridad;
use Modulos\Citas\Models\Cita;
use Modulos\Citas\Models\Cupo;
use Modulos\Citas\Models\Horario;
use Modulos\Citas\Models\Turno;
use Modulos\Citas\Services\EmisorTurnos;
use Modulos\Citas\Services\GeneradorCupos;
use Tests\TestCase;

/**
 * Ventanilla → cola → consultorio → pantalla, el flujo de la Etapa 3.
 * Fecha fija: lunes 4 de enero de 2027, 07:30. Horario 08:00–12:00: 6 fichas presenciales y 2 de prioridad.
 */
class TurnosTest extends TestCase
{
    use RefreshDatabase;

    private Centro $centro;

    private Horario $horario;

    private User $admision;

    private User $medico;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2027-01-04 07:30'));

        $this->centro = Centro::factory()->create();
        $this->horario = Horario::factory()->create(['centro_id' => $this->centro->id, 'dia_semana' => 1, 'vigente_desde' => '2027-01-01']);
        CentroServicio::create(['centro_id' => $this->centro->id, 'servicio_id' => $this->horario->servicio_id, 'prefijo_turno' => 'A', 'activo' => true]);
        app(GeneradorCupos::class)->generar($this->centro, today(), 1);

        $this->admision = $this->usuarioCon(Rol::Admision, $this->centro);
        $this->medico = $this->usuarioCon(Rol::Medico, $this->centro);
        $this->horario->personal->update(['user_id' => $this->medico->id]);
    }

    private function emitir(?Paciente $paciente = null, ?Prioridad $prioridad = null): Turno
    {
        $paciente ??= Paciente::factory()->create();

        $this->actingAs($this->admision)
            ->post(route('citas.ventanilla.emitir', $paciente), [
                'servicio_id' => $this->horario->servicio_id,
                'prioridad' => $prioridad?->value,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        return Turno::latest('secuencia')->firstOrFail();
    }

    private function accion(Turno $turno, string $accion, ?User $usuario = null)
    {
        return $this->actingAs($usuario ?? $this->medico)
            ->post(route('citas.consultorio.accion', ['turno' => $turno, 'accion' => $accion]));
    }

    public function test_la_ventanilla_numera_los_turnos_y_reserva_el_cupo(): void
    {
        $primero = $this->emitir();
        $segundo = $this->emitir();

        $this->assertSame(['A-001', 'A-002'], [$primero->numero, $segundo->numero]);
        $this->assertSame(EstadoTurno::EnEspera, $primero->estado);
        $this->assertSame($this->horario->personal_id, $primero->personal_id);

        $cita = Cita::with('cupo')->findOrFail($primero->cita_id);
        $this->assertSame(EstadoCita::Presente, $cita->estado);
        $this->assertSame(CanalCupo::Presencial, $cita->cupo->canal);
        $this->assertSame(EstadoCupo::Reservado, $cita->cupo->estado);
        $this->assertSame('08:00:00', $cita->cupo->hora);
    }

    public function test_enfermeria_ve_la_cola_del_dia_para_la_preconsulta(): void
    {
        $paciente = Paciente::factory()->create();
        $turno = $this->emitir($paciente);
        $this->emitir();
        $enfermera = $this->usuarioCon(Rol::Enfermeria, $this->centro);
        Personal::factory()->create(['centro_id' => $this->centro->id, 'user_id' => $enfermera->id]);

        $this->actingAs($enfermera)->get(route('citas.inicio'))->assertOk()->assertSee('Cola para enfermería');
        $this->get(route('citas.enfermeria.index'))->assertOk()
            ->assertSee($turno->numero)->assertSee($paciente->nombre_completo)
            ->assertSee('Tomar preconsulta')
            ->assertSee(route('historia.preconsultas.create', [$paciente, 'volver' => route('citas.enfermeria.index')]), false);

        // Tomada la preconsulta, vuelve a la cola y el paciente aparece marcado.
        $this->post(route('historia.preconsultas.store', $paciente), ['temperatura' => 36.5, 'volver' => route('citas.enfermeria.index')])
            ->assertRedirect(route('citas.enfermeria.index'));
        $this->get(route('citas.enfermeria.index'))->assertSee('Preconsulta tomada');

        // Nunca vuelve a otro sitio.
        $this->post(route('historia.preconsultas.store', $paciente), ['temperatura' => 36.5, 'volver' => 'https://otro.example/x'])
            ->assertRedirect(route('historia.inicio'));

        // Solo enfermería: ni la ventanilla ni el médico.
        $this->actingAs($this->admision)->get(route('citas.enfermeria.index'))->assertForbidden();
        $this->actingAs($this->medico)->get(route('citas.enfermeria.index'))->assertForbidden();
    }

    public function test_la_prioridad_usa_un_cupo_de_prioridad_y_pasa_adelante(): void
    {
        $normal = $this->emitir();
        $preferente = $this->emitir(prioridad: Prioridad::AdultoMayor);
        $emergencia = $this->emitir(prioridad: Prioridad::Emergencia);

        $this->assertSame(CanalCupo::Prioridad, Cita::with('cupo')->findOrFail($preferente->cita_id)->cupo->canal);
        $this->assertSame(
            [$emergencia->numero, $preferente->numero, $normal->numero],
            Turno::enOrdenDeAtencion()->pluck('numero')->all(),
        );
    }

    public function test_la_estimacion_cuenta_solo_a_quienes_estan_antes(): void
    {
        $emisor = app(EmisorTurnos::class);
        $primero = $this->emitir();
        $segundo = $this->emitir();

        $this->assertSame(0, $emisor->estimacion($primero)['adelante']);
        $this->assertSame(1, $emisor->estimacion($segundo)['adelante']);
        $this->assertSame('08:20', $emisor->estimacion($segundo)['hora']); // nunca antes de la hora de su cupo

        $this->actingAs($this->medico)->post(route('citas.consultorio.llamar'));
        $this->assertSame(0, $emisor->estimacion($primero->fresh())['adelante']);
        $this->assertSame(1, $emisor->estimacion($segundo->fresh())['adelante']);
    }

    public function test_sin_fichas_disponibles_la_ventanilla_avisa(): void
    {
        Cupo::query()->update(['estado' => EstadoCupo::Reservado]);

        $this->actingAs($this->admision)
            ->post(route('citas.ventanilla.emitir', Paciente::factory()->create()), ['servicio_id' => $this->horario->servicio_id])
            ->assertSessionHasErrors('turno');

        $this->assertSame(0, Turno::count());
    }

    public function test_no_da_dos_turnos_activos_del_mismo_servicio_al_mismo_paciente(): void
    {
        $paciente = Paciente::factory()->create();
        $this->emitir($paciente);

        $this->actingAs($this->admision)
            ->post(route('citas.ventanilla.emitir', $paciente), ['servicio_id' => $this->horario->servicio_id])
            ->assertSessionHasErrors('turno');

        $this->assertSame(1, Turno::count());
    }

    public function test_no_asigna_cupos_de_un_horario_que_ya_termino(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-04 12:10'));

        $this->actingAs($this->admision)
            ->post(route('citas.ventanilla.emitir', Paciente::factory()->create()), ['servicio_id' => $this->horario->servicio_id])
            ->assertSessionHasErrors('turno');
    }

    public function test_cancelar_un_turno_devuelve_la_ficha(): void
    {
        $turno = $this->emitir();

        $this->actingAs($this->admision)->post(route('citas.ventanilla.cancelar', $turno))->assertRedirect();

        $this->assertSame(EstadoTurno::Cancelado, $turno->fresh()->estado);
        $cita = Cita::with('cupo')->findOrFail($turno->cita_id);
        $this->assertSame(EstadoCita::Cancelada, $cita->estado);
        $this->assertSame(EstadoCupo::Libre, $cita->cupo->estado);

        // La misma persona puede volver a sacar ficha.
        $this->assertSame('A-002', $this->emitir(Paciente::findOrFail($cita->paciente_id))->numero);
    }

    /**
     * Criterio de "terminado" de la Etapa 3: de la ventanilla a la pantalla y al consultorio.
     */
    public function test_flujo_completo_de_ventanilla_a_consultorio(): void
    {
        Event::fake([CitaAtendida::class]);
        $turno = $this->emitir();

        $this->actingAs($this->medico)->post(route('citas.consultorio.llamar'))->assertSessionHasNoErrors();
        $this->assertSame(EstadoTurno::Llamado, $turno->fresh()->estado);

        $this->actingAs($this->admision)->getJson(route('citas.pantalla.estado'))
            ->assertOk()
            ->assertJsonPath('llamados.0.numero', 'A-001')
            ->assertJsonPath('llamados.0.consultorio', $this->horario->consultorio->nombre);

        $this->accion($turno, 'volver-a-llamar')->assertSessionHasNoErrors();
        $this->assertSame(2, $turno->fresh()->veces_llamado);

        $this->accion($turno, 'atender')->assertSessionHasNoErrors();
        $this->accion($turno, 'finalizar')->assertSessionHasNoErrors();

        $turno->refresh();
        $this->assertSame(EstadoTurno::Atendido, $turno->estado);
        $this->assertNotNull($turno->atendido_en);
        $this->assertSame(EstadoCita::Atendida, Cita::findOrFail($turno->cita_id)->estado);
        Event::assertDispatched(CitaAtendida::class, fn (CitaAtendida $e) => $e->citaId === $turno->cita_id);
    }

    public function test_un_paciente_que_no_se_presenta_queda_ausente(): void
    {
        $turno = $this->emitir();
        $this->actingAs($this->medico)->post(route('citas.consultorio.llamar'));

        $this->accion($turno, 'ausente')->assertSessionHasNoErrors();

        $this->assertSame(EstadoTurno::Ausente, $turno->fresh()->estado);
        $this->assertSame(EstadoCita::Ausente, Cita::findOrFail($turno->cita_id)->estado);
    }

    public function test_no_se_puede_llamar_al_siguiente_sin_terminar_el_actual(): void
    {
        $this->emitir();
        $this->emitir();

        $this->actingAs($this->medico)->post(route('citas.consultorio.llamar'))->assertSessionHasNoErrors();
        $this->actingAs($this->medico)->post(route('citas.consultorio.llamar'))->assertSessionHasErrors('turno');

        $this->assertSame(1, Turno::where('estado', EstadoTurno::Llamado)->count());
    }

    public function test_un_medico_no_atiende_turnos_de_otro_profesional(): void
    {
        $turno = $this->emitir();
        $otro = $this->usuarioCon(Rol::Medico, $this->centro);

        $this->accion($turno, 'atender', $otro)->assertForbidden();
        $this->actingAs($otro)->get(route('citas.consultorio.index'))->assertOk()->assertSee('no está vinculada');
    }

    public function test_la_pantalla_y_el_ticket_no_muestran_datos_personales(): void
    {
        $paciente = Paciente::factory()->create(['ci' => '9876543', 'nombres' => 'Zacarías']);
        $turno = $this->emitir($paciente);
        $this->actingAs($this->medico)->post(route('citas.consultorio.llamar'));

        $pantalla = $this->actingAs($this->usuarioCon(Rol::Pantalla, $this->centro));
        $json = $pantalla->getJson(route('citas.pantalla.estado'))->assertOk()->getContent();
        $html = $pantalla->get(route('citas.pantalla.index'))->assertOk()->getContent();
        $ticket = $this->actingAs($this->admision)->get(route('citas.ventanilla.ticket', $turno))->assertOk()->assertSee('A-001')->getContent();

        foreach ([$json, $html, $ticket] as $contenido) {
            $this->assertStringNotContainsString('9876543', $contenido);
            $this->assertStringNotContainsString('Zacarías', $contenido);
            $this->assertStringNotContainsString($paciente->apellido_paterno, $contenido);
            $this->assertDoesNotMatchRegularExpression('#(src|href)="https?://(?!localhost|127\.0\.0\.1)#', $contenido);
        }
    }

    public function test_indicadores_del_dia(): void
    {
        $atendido = $this->emitir();
        $this->emitir();
        $this->actingAs($this->medico)->post(route('citas.consultorio.llamar'));
        $this->travel(15)->minutes();
        $this->accion($atendido, 'atender');
        $this->accion($atendido, 'finalizar');

        $this->actingAs($this->admision)->get(route('citas.ventanilla.index'))
            ->assertOk()
            ->assertViewHas('indicadores', fn (array $i) => $i['emitidos'] === 2 && $i['atendidos'] === 1 && $i['en_espera'] === 1);
    }

    public function test_acceso_por_rol(): void
    {
        $pantalla = $this->usuarioCon(Rol::Pantalla, $this->centro);
        $turno = $this->emitir();

        $this->actingAs($pantalla)->get(route('citas.ventanilla.index'))->assertForbidden();
        $this->actingAs($pantalla)->get(route('citas.consultorio.index'))->assertForbidden();
        $this->actingAs($this->medico)->get(route('citas.ventanilla.index'))->assertForbidden();
        $this->actingAs($this->medico)->post(route('citas.ventanilla.cancelar', $turno))->assertForbidden();
        $this->actingAs($this->admision)->post(route('citas.consultorio.llamar'))->assertForbidden();

        // Otro centro no ve ni cancela los turnos de este.
        $ajeno = $this->usuarioCon(Rol::Admision, Centro::factory()->create());
        $this->actingAs($ajeno)->get(route('citas.ventanilla.ticket', $turno))->assertForbidden();
        $this->actingAs($ajeno)->getJson(route('citas.pantalla.estado'))->assertOk()->assertJsonCount(0, 'llamados');
    }

    public function test_registrar_paciente_desde_la_ventanilla_vuelve_a_la_ventanilla(): void
    {
        $datos = Paciente::factory()->make()->only(['ci', 'ci_expedido', 'nombres', 'apellido_paterno', 'apellido_materno', 'sexo', 'idioma']);
        $datos['fecha_nacimiento'] = '1990-05-10';
        $datos['ci_expedido'] = $datos['ci_expedido']?->value;
        $datos['sexo'] = $datos['sexo']->value;
        $datos['idioma'] = $datos['idioma']->value;

        $respuesta = $this->actingAs($this->admision)->post(route('pacientes.store'), $datos + ['volver' => '/citas/ventanilla']);
        $paciente = Paciente::latest('created_at')->firstOrFail();
        $respuesta->assertRedirect(url('/citas/ventanilla').'?paciente='.$paciente->id);

        $this->actingAs($this->admision)->get('/citas/ventanilla?paciente='.$paciente->id)
            ->assertRedirect(route('citas.ventanilla.paciente', $paciente));

        // Una dirección externa se ignora.
        $this->actingAs($this->admision)
            ->post(route('pacientes.store'), array_merge($datos, ['ci' => '1234567', 'volver' => '//sitio-malicioso.com']))
            ->assertRedirect(route('pacientes.show', Paciente::where('ci', '1234567')->sole()));
    }
}
