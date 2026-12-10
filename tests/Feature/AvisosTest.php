<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Centro;
use App\Models\Notificacion;
use App\Models\Paciente;
use App\Notificaciones\Aviso;
use App\Notificaciones\Canales\CanalSms;
use App\Notificaciones\Canales\CanalWhatsapp;
use App\Notificaciones\CanalNotificacion;
use App\Notificaciones\Celular;
use App\Notificaciones\Notificador;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use LogicException;
use RuntimeException;
use Tests\TestCase;

/**
 * Etapa 14: avisos al paciente por SMS o WhatsApp. Cola con consentimiento, horario,
 * reintentos y canales de respaldo; sin datos personales en los registros.
 */
class AvisosTest extends TestCase
{
    use RefreshDatabase;

    private Notificador $notificador;

    private Paciente $paciente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2027-03-10 10:00'));
        Http::preventStrayRequests();
        $this->notificador = app(Notificador::class);
        $this->paciente = Paciente::factory()->create(['celular' => '71234567', 'acepta_avisos' => true]);
        config(['salud.notificaciones' => ['simulado']]);
    }

    public function test_celular_en_formato_internacional(): void
    {
        $this->assertSame('+59171234567', Celular::internacional('7123-4567'));
        $this->assertSame('+59161234567', Celular::internacional('+591 612 34567'));
        $this->assertNull(Celular::internacional('2241234'));   // fijo
        $this->assertNull(Celular::internacional('81234567'));
        $this->assertNull(Celular::internacional(null));
    }

    public function test_solo_encola_con_canal_consentimiento_y_celular_y_sin_repetir(): void
    {
        $avisar = fn (Paciente $p, string $clave = 'x:1', $vence = null) => $this->notificador->avisar($p, 'prueba', $clave, 'Hola', $vence);

        $this->assertNotNull($avisar($this->paciente));
        $this->assertNull($avisar($this->paciente));                                        // misma clave
        $this->assertNull($avisar(Paciente::factory()->create(['celular' => '71234567', 'acepta_avisos' => false]), 'x:2'));
        $this->assertNull($avisar(Paciente::factory()->create(['celular' => null, 'acepta_avisos' => true]), 'x:3'));
        $this->assertNull($avisar($this->paciente, 'x:4', now()->subMinute()));             // ya venció
        config(['salud.notificaciones' => []]);
        $this->assertNull($avisar($this->paciente, 'x:5'));
        $this->assertSame(1, Notificacion::count());

        // Cifrado en la base.
        $fila = DB::table('notificaciones')->sole();
        $this->assertStringNotContainsString('71234567', $fila->celular);
        $this->assertStringNotContainsString('Hola', $fila->texto);

        config(['salud.notificaciones' => ['simulado']]);
        $this->expectException(LogicException::class);
        $this->notificador->avisar($this->paciente, 'prueba', 'x:7', str_repeat('a', 321));
    }

    public function test_respeta_el_horario_de_avisos(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-03-10 21:30'));
        $noche = $this->notificador->avisar($this->paciente, 'prueba', 'noche', 'Hola');
        $this->assertSame('2027-03-11 08:00', $noche->enviar_desde->format('Y-m-d H:i'));
        $this->assertSame(0, $this->notificador->procesar()['enviadas']);

        $this->travelTo(CarbonImmutable::parse('2027-03-11 08:00'));
        $this->assertSame(1, $this->notificador->procesar()['enviadas']);
        $this->assertSame(Notificacion::ENVIADA, $noche->fresh()->estado);
    }

    public function test_usa_el_canal_de_respaldo_y_reintenta_hasta_rendirse(): void
    {
        $roto = $this->canal('roto', fallar: true);
        $bueno = $this->canal('bueno');
        $this->notificador->registrar($roto);
        $this->notificador->registrar($bueno);

        // Primero el que falla, después el de respaldo: sale una sola vez.
        config(['salud.notificaciones' => ['roto', 'bueno']]);
        $primero = $this->notificador->avisar($this->paciente, 'prueba', 'a', 'Uno');
        $this->notificador->procesar();
        $this->assertSame(['enviada', 'bueno'], [$primero->fresh()->estado, $primero->fresh()->canal]);
        $this->assertCount(1, $bueno->avisos);

        // Solo el que falla: espera 1, 5, 15, 60 y 180 minutos y después se da por no enviado.
        config(['salud.notificaciones' => ['roto']]);
        $segundo = $this->notificador->avisar($this->paciente, 'prueba', 'b', 'Dos');
        foreach (Notificador::ESPERAS as $minutos) {
            $this->assertSame(1, $this->notificador->procesar()['reintentos']);
            $this->assertSame(0, $this->notificador->procesar()['reintentos']); // todavía no toca
            $this->travel($minutos)->minutes();
        }
        $this->assertSame(1, $this->notificador->procesar()['fallidas']);

        $fila = DB::table('notificaciones')->where('id', $segundo->id)->first();
        $this->assertSame(['fallida', 6, 'RuntimeException', null, null], [$fila->estado, $fila->intentos, $fila->error, $fila->celular, $fila->texto]);
    }

    public function test_vencidos_y_cancelados_no_salen(): void
    {
        $vence = $this->notificador->avisar($this->paciente, 'prueba', 'v', 'Hola', now()->addMinutes(30));
        $cancelado = $this->notificador->avisar($this->paciente, 'prueba', 'c', 'Hola');
        $this->notificador->cancelar('c');

        $this->travel(1)->hours();
        $this->assertSame(['enviadas' => 0, 'reintentos' => 0, 'fallidas' => 0, 'vencidas' => 1], $this->notificador->procesar());
        $this->assertSame(Notificacion::VENCIDA, $vence->fresh()->estado);
        $this->assertSame([Notificacion::CANCELADA, null], [$cancelado->fresh()->estado, DB::table('notificaciones')->where('id', $cancelado->id)->value('texto')]);
    }

    public function test_canal_sms_por_el_celular_android_o_json(): void
    {
        config(['salud.avisos.sms' => ['formato' => 'android', 'url' => 'http://192.168.1.50:8080/message', 'usuario' => 'sv', 'clave' => 'secreta']]);
        Http::fake(['192.168.1.50:8080/*' => Http::response(['id' => 'abc'], 202), 'sms.ejemplo.bo/*' => Http::response([], 200)]);

        (new CanalSms)->enviar(new Aviso('+59171234567', 'Atención mañana'));
        Http::assertSent(fn (Request $r) => $r->url() === 'http://192.168.1.50:8080/message'
            && $r->hasHeader('Authorization', 'Basic '.base64_encode('sv:secreta'))
            && $r['message'] === 'Atencion manana' && $r['phoneNumbers'] === ['+59171234567']);

        config(['salud.avisos.sms' => ['formato' => 'json', 'url' => 'https://sms.ejemplo.bo/enviar', 'usuario' => null, 'clave' => 'tk']]);
        (new CanalSms)->enviar(new Aviso('+59171234567', 'Hola'));
        Http::assertSent(fn (Request $r) => $r->url() === 'https://sms.ejemplo.bo/enviar' && $r->hasHeader('Authorization', 'Bearer tk') && $r['to'] === '+59171234567');

        config(['salud.avisos.sms.url' => null]);
        $this->assertSame('SALUD_SMS_URL', (new CanalSms)->faltaConfigurar());
        $this->expectException(RuntimeException::class);
        (new CanalSms)->enviar(new Aviso('+59171234567', 'Hola'));
    }

    public function test_canal_whatsapp_con_plantilla(): void
    {
        $this->assertSame('SALUD_WHATSAPP_TOKEN', (new CanalWhatsapp)->faltaConfigurar());
        config(['salud.avisos.whatsapp' => ['token' => 'tk', 'numero_id' => '123', 'plantilla' => 'aviso_salud', 'idioma' => 'es', 'version' => 'v21.0']]);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'w']]])]);

        (new CanalWhatsapp)->enviar(new Aviso('+59171234567', "Linea uno\nlinea dos"));

        Http::assertSent(fn (Request $r) => $r->url() === 'https://graph.facebook.com/v21.0/123/messages'
            && $r->hasHeader('Authorization', 'Bearer tk')
            && $r['to'] === '59171234567' && $r['type'] === 'template' && $r['template']['name'] === 'aviso_salud'
            && $r['template']['components'][0]['parameters'][0]['text'] === 'Linea uno linea dos');
    }

    public function test_sin_conexion_el_aviso_espera(): void
    {
        config(['salud.notificaciones' => ['sms'], 'salud.avisos.sms' => ['formato' => 'android', 'url' => 'http://192.168.1.50:8080/message', 'usuario' => 'sv', 'clave' => 'x']]);
        Http::fake(['*' => Http::sequence()->pushFailedConnection()->push([], 202)]);
        $aviso = $this->notificador->avisar($this->paciente, 'prueba', 'red', 'Hola');

        $this->assertSame(1, $this->notificador->procesar()['reintentos']);
        $this->assertSame(['pendiente', 'ConnectionException'], [$aviso->fresh()->estado, $aviso->fresh()->error]);

        $this->travel(2)->minutes();
        $this->assertSame(1, $this->notificador->procesar()['enviadas']);
    }

    public function test_comando_y_pantalla_de_avisos(): void
    {
        $this->artisan('salud:avisos --prueba=71234567 --canal=simulado')->expectsOutputToContain('enviado por simulado')->assertSuccessful();
        $this->artisan('salud:avisos --prueba=2241234 --canal=simulado')->assertFailed();
        $this->artisan('salud:avisos --prueba=71234567 --canal=sms')->expectsOutputToContain('Falta configurar SALUD_SMS_URL')->assertFailed();

        $centro = Centro::factory()->create();
        $otro = Centro::factory()->create();
        $this->notificador->avisar($this->paciente, 'citas.recordatorio', 'mio', 'Texto secreto', null, $centro->id);
        $this->notificador->avisar($this->paciente, 'citas.recordatorio', 'ajeno', 'Texto', null, $otro->id);
        $this->artisan('salud:avisos')->expectsOutputToContain('Enviados: 2')->assertSuccessful();

        $this->actingAs($this->usuarioCon(Rol::AdminCentro, $centro))
            ->get(route('avisos.index'))->assertOk()
            ->assertSee('Recordatorio de ficha')->assertSee('simulado')
            ->assertDontSee('71234567')->assertDontSee('Texto secreto')
            ->assertViewHas('ultimos', fn ($ultimos) => $ultimos->count() === 1);
        $this->actingAs($this->usuarioCon(Rol::Admision, $centro))->get(route('avisos.index'))->assertForbidden();

        config(['salud.notificaciones' => ['sms', 'telegrama']]);
        $this->artisan('salud:verificar')->expectsOutputToContain('Falta SALUD_SMS_URL');
    }

    private function canal(string $nombre, bool $fallar = false): CanalNotificacion
    {
        return new class($nombre, $fallar) implements CanalNotificacion
        {
            /** @var list<Aviso> */
            public array $avisos = [];

            public function __construct(private string $nombre, private bool $fallar) {}

            public function nombre(): string
            {
                return $this->nombre;
            }

            public function enviar(Aviso $aviso): void
            {
                if ($this->fallar) {
                    throw new RuntimeException('Sin saldo para '.$aviso->celular);
                }
                $this->avisos[] = $aviso;
            }
        };
    }
}
