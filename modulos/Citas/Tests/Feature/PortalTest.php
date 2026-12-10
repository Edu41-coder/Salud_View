<?php

namespace Modulos\Citas\Tests\Feature;

use App\Models\Centro;
use App\Models\CentroServicio;
use App\Models\Notificacion;
use App\Models\Paciente;
use App\Notificaciones\Aviso;
use App\Notificaciones\CanalNotificacion;
use App\Notificaciones\Notificador;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use Modulos\Citas\Enums\CanalCupo;
use Modulos\Citas\Enums\CanalOrigen;
use Modulos\Citas\Enums\EstadoCita;
use Modulos\Citas\Enums\EstadoCupo;
use Modulos\Citas\Models\Cita;
use Modulos\Citas\Models\ClaveQr;
use Modulos\Citas\Models\Cupo;
use Modulos\Citas\Models\Horario;
use Modulos\Citas\Services\GeneradorCupos;
use Modulos\Citas\Services\Qr\ClavesQr;
use Modulos\Citas\Services\ReservadorCitas;
use Tests\TestCase;

/**
 * Portal del paciente (Etapa 6), en el servidor central. Lunes 4 de enero de 2027, 06:30.
 */
class PortalTest extends TestCase
{
    use RefreshDatabase;

    private Centro $centro;

    private Horario $horario;

    private Paciente $paciente;

    protected function setUp(): void
    {
        parent::setUp();

        config(['salud.modo' => 'central', 'salud.centro' => null]);
        $this->travelTo(CarbonImmutable::parse('2027-01-04 06:30'));

        $this->centro = Centro::factory()->create(['codigo' => 'CS-WEB', 'municipio' => 'La Paz']);
        $this->horario = Horario::factory()->create(['centro_id' => $this->centro->id, 'dia_semana' => 1, 'vigente_desde' => '2027-01-01']);
        CentroServicio::create(['centro_id' => $this->centro->id, 'servicio_id' => $this->horario->servicio_id, 'prefijo_turno' => 'A', 'activo' => true]);
        app(GeneradorCupos::class)->generar($this->centro, today(), 8);
        ClaveQr::create(['centro_id' => $this->centro->id, 'clave' => ClavesQr::generar()]);

        $this->paciente = Paciente::factory()->create([
            'ci' => '6012345', 'ci_complemento' => '', 'fecha_nacimiento' => '1990-05-17',
            'nombres' => 'Rosaura', 'apellido_paterno' => 'Quispe', 'celular' => '71234567',
        ]);
    }

    private function identificarse(string $ci = '6012345', string $fecha = '1990-05-17', array $extra = []): TestResponse
    {
        $this->get('/ficha')->assertOk();
        $respuesta = session('captcha.portal.respuesta');
        $this->travel(3)->seconds();

        return $this->post('/ficha', ['ci' => $ci, 'ci_complemento' => '', 'fecha_nacimiento' => $fecha, 'captcha' => (string) $respuesta, ...$extra]);
    }

    private function cupoOtroDia(): Cupo
    {
        return Cupo::where('canal', CanalCupo::Online)->where('estado', EstadoCupo::Libre)
            ->whereDate('fecha', '>', today())->orderBy('fecha')->orderBy('hora')->firstOrFail();
    }

    private function cupoEnLinea(int $indice = 0): Cupo
    {
        return Cupo::where('canal', CanalCupo::Online)->where('estado', EstadoCupo::Libre)
            ->orderBy('fecha')->orderBy('hora')->skip($indice)->firstOrFail();
    }

    public function test_el_portal_solo_existe_en_el_central(): void
    {
        config(['salud.modo' => 'local', 'salud.centro' => 'CS-WEB']);

        $this->get('/ficha')->assertNotFound();
    }

    public function test_un_paciente_registrado_saca_su_ficha_y_la_descarga(): void
    {
        $this->identificarse()->assertRedirect(route('citas.portal.citas'));

        // Elige centro y servicio: solo ve horarios en línea.
        $this->get(route('citas.portal.reservar'))->assertOk()->assertSee($this->centro->nombre);
        $cupo = $this->cupoEnLinea();
        $this->get(route('citas.portal.reservar', ['centro' => $this->centro->id, 'servicio' => $this->horario->servicio_id]))
            ->assertOk()
            ->assertSee(route('citas.portal.confirmar', ['cupo' => $cupo->id]), false);
        $presencial = Cupo::where('canal', CanalCupo::Presencial)->firstOrFail();
        $this->get(route('citas.portal.confirmar', ['cupo' => $presencial->id]))->assertRedirect(route('citas.portal.reservar'));

        $this->get(route('citas.portal.confirmar', ['cupo' => $cupo->id]))->assertOk()->assertSee('Reservar esta ficha');
        $respuesta = $this->post(route('citas.portal.guardar'), ['cupo_id' => $cupo->id]);

        $cita = Cita::sole();
        $respuesta->assertRedirect(route('citas.portal.comprobante', $cita));
        $this->assertSame(CanalOrigen::Web, $cita->canal_origen);
        $this->assertSame('central', $cita->origen);
        $this->assertSame($this->paciente->id, $cita->paciente_id);
        $this->assertNotNull($cita->codigo_corto);
        $this->assertSame(EstadoCupo::Reservado, $cupo->fresh()->estado);

        // Comprobante e imagen: QR y código, sin nombre ni CI.
        $this->get(route('citas.portal.comprobante', $cita))->assertOk()
            ->assertSee($cita->codigo_corto)->assertSee('<svg', false)
            ->assertDontSee('Rosaura')->assertDontSee('6012345');
        $imagen = $this->get(route('citas.portal.imagen', $cita))->assertOk();
        $this->assertStringStartsWith('image/svg+xml', $imagen->headers->get('Content-Type'));
        $this->assertStringContainsString($cita->codigo_corto, $imagen->getContent());
        $this->assertStringNotContainsString('Rosaura', $imagen->getContent());
        $this->assertStringNotContainsString('6012345', $imagen->getContent());

        // Y aparece en «Mis fichas».
        $this->get(route('citas.portal.citas'))->assertOk()->assertSee('Rosaura')->assertSee('Ver comprobante');
    }

    public function test_quien_no_esta_registrado_se_registra_al_sacar_su_primera_ficha(): void
    {
        $this->identificarse('8123456', '2001-02-03')->assertRedirect(route('citas.portal.registro'));
        $this->get(route('citas.portal.registro'))->assertOk()->assertSee('terminado en 456');

        // Sin aceptar el uso de los datos no avanza.
        $datos = ['nombres' => 'Wilma', 'apellido_paterno' => 'Mamani', 'ci_expedido' => 'LP', 'sexo' => 'F', 'idioma' => 'ay', 'celular' => '76655443'];
        $this->post(route('citas.portal.registrar'), $datos)->assertSessionHasErrors('acepto');
        $this->post(route('citas.portal.registrar'), $datos + ['acepto' => '1'])->assertRedirect(route('citas.portal.reservar'));

        // Todavía no existe: se registra junto con la ficha, en el centro elegido.
        $this->assertSame(1, Paciente::count());
        $cupo = $this->cupoEnLinea();
        $this->post(route('citas.portal.guardar'), ['cupo_id' => $cupo->id])->assertRedirect();

        $nuevo = Paciente::where('ci', '8123456')->sole();
        $this->assertSame(Paciente::idPara('8123456', '', config('salud.red_clave')), $nuevo->id); // mismo id que le daría cualquier centro
        $this->assertSame($this->centro->id, $nuevo->centro_registro_id);
        $this->assertSame('2001-02-03', $nuevo->fecha_nacimiento->toDateString());
        $this->assertSame('central', $nuevo->origen);
        $this->assertSame($nuevo->id, Cita::sole()->paciente_id);

        // Ya identificado: ve su ficha.
        $this->get(route('citas.portal.citas'))->assertOk()->assertSee('Wilma');
    }

    public function test_una_fecha_equivocada_no_revela_nada_y_el_carnet_se_bloquea_tras_varios_intentos(): void
    {
        // Mismo camino que alguien no registrado: no se sabe si el carnet existe.
        $this->identificarse(fecha: '1991-01-01')->assertRedirect(route('citas.portal.registro'));

        // Y no puede registrarse encima del paciente que ya existe.
        $this->post(route('citas.portal.registrar'), ['nombres' => 'Otra', 'apellido_paterno' => 'Persona', 'ci_expedido' => 'LP', 'sexo' => 'F', 'idioma' => 'es', 'acepto' => '1'])
            ->assertRedirect(route('citas.portal.inicio'))
            ->assertSessionHasErrors('ci');
        $this->assertSame('Rosaura', $this->paciente->fresh()->nombres);

        foreach (range(2, 5) as $intento) {
            $this->identificarse(fecha: "1991-01-0{$intento}");
        }
        $this->identificarse()->assertSessionHasErrors(['ci' => 'Demasiados intentos con este carnet. Intenta de nuevo en 15 minutos.']);

        $this->travel(16)->minutes();
        $this->identificarse()->assertRedirect(route('citas.portal.citas'));
    }

    public function test_el_captcha_y_el_campo_trampa_frenan_a_los_robots(): void
    {
        $this->get('/ficha');
        $this->travel(3)->seconds();
        $this->post('/ficha', ['ci' => '6012345', 'fecha_nacimiento' => '1990-05-17', 'captcha' => '99'])->assertSessionHasErrors('captcha');

        // Demasiado rápido para una persona.
        $this->get('/ficha');
        $this->post('/ficha', ['ci' => '6012345', 'fecha_nacimiento' => '1990-05-17', 'captcha' => (string) session('captcha.portal.respuesta')])
            ->assertSessionHasErrors('captcha');

        $this->identificarse(extra: ['sitio_web' => 'http://spam.test'])->assertSessionHasErrors('sitio_web');

        // Sin identificarse no se entra a ninguna página interna.
        $this->get(route('citas.portal.reservar'))->assertRedirect(route('citas.portal.inicio'));
        $this->assertSame(0, Cita::count());
    }

    public function test_hay_un_limite_de_fichas_pendientes_por_persona(): void
    {
        config(['citas.en_linea.max_activas' => 1]);
        $this->identificarse();

        $this->post(route('citas.portal.guardar'), ['cupo_id' => $this->cupoEnLinea()->id])->assertRedirect();
        $this->from(route('citas.portal.reservar'))
            ->post(route('citas.portal.guardar'), ['cupo_id' => $this->cupoEnLinea()->id])
            ->assertSessionHasErrors(['turno' => 'Ya tienes 1 fichas pendientes. Usa o cancela alguna antes de sacar otra.']);
        $this->assertSame(1, Cita::count());
    }

    public function test_cancela_solo_sus_fichas_en_linea_y_el_horario_se_libera(): void
    {
        $this->identificarse();
        $cupo = $this->cupoEnLinea();
        $this->post(route('citas.portal.guardar'), ['cupo_id' => $cupo->id]);
        $cita = Cita::sole();

        // Una ficha de la ventanilla (local) se ve, pero no se cancela desde el portal.
        $presencial = Cupo::where('canal', CanalCupo::Presencial)->whereDate('fecha', '>', today())->orderBy('hora')->firstOrFail();
        config(['salud.modo' => 'local', 'salud.centro' => 'CS-WEB']);
        $deVentanilla = app(ReservadorCitas::class)->reservar($this->paciente, $this->centro, $presencial->id, CanalOrigen::Telefono, null, null);
        config(['salud.modo' => 'central', 'salud.centro' => null]);
        $this->from(route('citas.portal.citas'))->post(route('citas.portal.cancelar', $deVentanilla))->assertSessionHasErrors('turno');
        $this->assertSame(EstadoCita::Reservada, $deVentanilla->fresh()->estado);

        // La ficha de otra persona no existe para este paciente.
        $ajena = Cita::create(['cupo_id' => $this->cupoEnLinea()->id, 'paciente_id' => Paciente::factory()->create()->id, 'centro_id' => $this->centro->id, 'canal_origen' => CanalOrigen::Web, 'estado' => EstadoCita::Reservada]);
        $this->get(route('citas.portal.comprobante', $ajena))->assertNotFound();
        $this->post(route('citas.portal.cancelar', $ajena))->assertNotFound();

        $this->post(route('citas.portal.cancelar', $cita))->assertRedirect(route('citas.portal.citas'));
        $this->assertSame(EstadoCita::Cancelada, $cita->fresh()->estado);
        $this->assertSame(EstadoCupo::Libre, $cupo->fresh()->estado);
    }

    public function test_desde_la_hora_de_corte_ya_no_se_ofrecen_las_fichas_en_linea_de_hoy(): void
    {
        $hoy = Cupo::where('canal', CanalCupo::Online)->whereDate('fecha', today())->orderBy('hora')->firstOrFail();
        $this->travelTo(CarbonImmutable::parse('2027-01-04 07:00'));
        $this->identificarse();

        $this->get(route('citas.portal.confirmar', ['cupo' => $hoy->id]))->assertRedirect(route('citas.portal.reservar'));
        $this->from(route('citas.portal.reservar'))->post(route('citas.portal.guardar'), ['cupo_id' => $hoy->id])->assertSessionHasErrors('turno');

        // Los del lunes siguiente siguen disponibles.
        $proximo = Cupo::where('canal', CanalCupo::Online)->whereDate('fecha', '>', today())->orderBy('fecha')->orderBy('hora')->firstOrFail();
        $this->get(route('citas.portal.confirmar', ['cupo' => $proximo->id]))->assertOk();
        $this->get(route('citas.portal.reservar', ['centro' => $this->centro->id, 'servicio' => $this->horario->servicio_id]))
            ->assertSee(route('citas.portal.confirmar', ['cupo' => $proximo->id]), false)
            ->assertDontSee(route('citas.portal.confirmar', ['cupo' => $hoy->id]), false);
    }

    public function test_avisa_por_los_canales_activos_sin_datos_personales(): void
    {
        $canal = new class implements CanalNotificacion
        {
            /** @var list<Aviso> */
            public array $avisos = [];

            public function nombre(): string
            {
                return 'prueba';
            }

            public function enviar(Aviso $aviso): void
            {
                $this->avisos[] = $aviso;
            }
        };
        app(Notificador::class)->registrar($canal);
        config(['salud.notificaciones' => ['prueba', 'desconocido']]);

        // Sin consentimiento, no hay aviso.
        $this->identificarse();
        $this->post(route('citas.portal.guardar'), ['cupo_id' => $this->cupoEnLinea()->id]);
        $this->assertSame(0, Notificacion::count());

        $this->paciente->update(['acepta_avisos' => true]);
        $this->post(route('citas.portal.guardar'), ['cupo_id' => $this->cupoOtroDia()->id]);
        $cita = Cita::latest('created_at')->latest('id')->firstOrFail();

        // A las 06:30 espera al horario de avisos (desde las 08:00).
        $aviso = Notificacion::sole();
        $this->assertSame(Notificacion::PENDIENTE, $aviso->estado);
        $this->assertSame('08:00', $aviso->enviar_desde->format('H:i'));
        $this->assertSame(0, app(Notificador::class)->procesar()['enviadas']);

        $this->travelTo(today()->setTime(8, 1));
        $this->assertSame(1, app(Notificador::class)->procesar()['enviadas']);
        $this->assertCount(1, $canal->avisos);
        $this->assertSame('+59171234567', $canal->avisos[0]->celular);
        $this->assertStringContainsString($cita->codigo_corto, $canal->avisos[0]->texto);
        $this->assertStringNotContainsString('Rosaura', $canal->avisos[0]->texto);
        $this->assertStringNotContainsString('6012345', $canal->avisos[0]->texto);

        // Después de enviar no quedan ni el número ni el texto.
        $fila = DB::table('notificaciones')->sole();
        $this->assertSame(['enviada', 'prueba', null, null], [$fila->estado, $fila->canal, $fila->celular, $fila->texto]);
    }

    public function test_un_canal_que_falla_no_impide_la_reserva(): void
    {
        app(Notificador::class)->registrar(new class implements CanalNotificacion
        {
            public function nombre(): string
            {
                return 'roto';
            }

            public function enviar(Aviso $aviso): void
            {
                throw new \RuntimeException('Sin saldo para '.$aviso->celular);
            }
        });
        config(['salud.notificaciones' => ['roto']]);
        $this->paciente->update(['acepta_avisos' => true]);

        $this->identificarse();
        $this->post(route('citas.portal.guardar'), ['cupo_id' => $this->cupoOtroDia()->id])->assertRedirect();
        $this->assertSame(1, Cita::count());

        Log::spy();
        $this->travelTo(today()->setTime(9, 0));
        $this->assertSame(1, app(Notificador::class)->procesar()['reintentos']);
        $this->assertSame(['pendiente', 'RuntimeException'], [Notificacion::sole()->estado, Notificacion::sole()->error]);
        Log::shouldHaveReceived('warning')->with('Aviso no enviado', ['canal' => 'roto', 'error' => 'RuntimeException']);
    }
}
