<?php

namespace Tests\Feature\Sync;

use App\Enums\Rol;
use App\Models\Centro;
use App\Models\CentroServicio;
use App\Models\Paciente;
use App\Models\Servicio;
use App\Models\User;
use App\Sync\Sincronizador;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as PeticionCliente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Modulos\Citas\Enums\CanalCupo;
use Modulos\Citas\Enums\CanalOrigen;
use Modulos\Citas\Enums\EstadoCita;
use Modulos\Citas\Enums\EstadoCupo;
use Modulos\Citas\Models\Cita;
use Modulos\Citas\Models\ClaveQr;
use Modulos\Citas\Models\Cupo;
use Modulos\Citas\Models\Horario;
use Modulos\Citas\Services\EmisorTurnos;
use Modulos\Citas\Services\GeneradorCupos;
use Modulos\Citas\Services\Qr\CanjeadorQr;
use Modulos\Citas\Services\Qr\FirmaQr;
use Modulos\Citas\Services\Qr\QrValidado;
use PDO;
use Tests\TestCase;

/**
 * Criterio de «terminado» de la Etapa 5: dos instancias (un centro y el central, cada
 * una con su base de datos) intercambian datos tras cortes de conexión simulados.
 *
 * El centro usa salud_view_test; el central, salud_view_test_central. Las llamadas HTTP
 * del centro se atienden en este mismo proceso con la API real del central, cambiando
 * la conexión y el modo mientras dura cada petición. Lunes 4 de enero de 2027.
 */
class DosInstanciasTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'https://central.test';

    private bool $conexion = true;

    private bool $perderRespuesta = false;

    private Centro $centro;

    private Horario $horario;

    private User $ventanilla;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2027-01-04 06:30'));
        $this->prepararCentral();

        // El centro CS-TEST (servidor local de las pruebas).
        $this->centro = Centro::factory()->create(['codigo' => 'CS-TEST']);
        $servicio = Servicio::factory()->create(['codigo' => 'MGEN']);
        CentroServicio::create(['centro_id' => $this->centro->id, 'servicio_id' => $servicio->id, 'prefijo_turno' => 'A', 'activo' => true]);
        $this->horario = Horario::factory()->create([
            'centro_id' => $this->centro->id, 'servicio_id' => $servicio->id, 'dia_semana' => 1, 'vigente_desde' => '2027-01-01',
        ]);
        app(GeneradorCupos::class)->generar($this->centro, today(), 7);
        $this->ventanilla = $this->usuarioCon(Rol::Admision, $this->centro);

        // El central: el mismo centro y servicio (mismos ids), y el token del centro.
        $token = $this->enCentral(function () {
            $centro = Centro::factory()->create(['codigo' => 'CS-TEST']);
            Servicio::factory()->create(['codigo' => 'MGEN']);

            return $centro->createToken('sync', ['sync'])->plainTextToken;
        });

        config(['salud.sync.url' => self::URL, 'salud.sync.token' => $token]);
        Http::fake([self::URL.'/*' => fn (PeticionCliente $peticion) => $this->atenderEnCentral($peticion)]);
        $this->pasaElTiempo();
    }

    private function prepararCentral(): void
    {
        $base = config('database.connections.mariadb');
        $nombre = $base['database'].'_central';

        // Conexión aparte: un CREATE DATABASE en la conexión de la prueba cerraría su transacción.
        (new PDO("mysql:host={$base['host']};port={$base['port']}", $base['username'], $base['password']))
            ->exec("CREATE DATABASE IF NOT EXISTS `{$nombre}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        config(['database.connections.central' => ['database' => $nombre] + $base]);
        Artisan::call('migrate:fresh', ['--database' => 'central', '--force' => true]);
    }

    /**
     * Ejecuta algo «en el servidor central»: otra base de datos y SALUD_MODO=central.
     */
    private function enCentral(callable $accion): mixed
    {
        $antes = ['database.default' => config('database.default'), 'salud.modo' => config('salud.modo'), 'salud.centro' => config('salud.centro')];
        config(['database.default' => 'central', 'salud.modo' => 'central', 'salud.centro' => null]);
        DB::setDefaultConnection('central');

        try {
            return $accion();
        } finally {
            config($antes);
            DB::setDefaultConnection($antes['database.default']);
        }
    }

    private function atenderEnCentral(PeticionCliente $peticion)
    {
        if (! $this->conexion) {
            return Http::failedConnection();
        }

        $respuesta = $this->enCentral(function () use ($peticion) {
            $interna = Request::create($peticion->url(), $peticion->method(), [], [], [], [
                'HTTP_AUTHORIZATION' => $peticion->header('Authorization')[0] ?? '',
                'HTTP_ACCEPT' => 'application/json',
                'CONTENT_TYPE' => 'application/json',
            ], $peticion->method() === 'GET' ? null : $peticion->body());

            app('auth')->forgetGuards();
            $salida = app(Kernel::class)->handle($interna);
            app('auth')->forgetGuards();

            return Http::response($salida->getContent(), $salida->getStatusCode(), ['Content-Type' => 'application/json']);
        });

        // El central procesó la petición, pero la respuesta se pierde por el camino.
        if ($this->perderRespuesta) {
            $this->perderRespuesta = false;

            return Http::failedConnection();
        }

        return $respuesta;
    }

    private function sincronizar(): array
    {
        $this->pasaElTiempo();

        return app(Sincronizador::class)->sincronizar();
    }

    private function pasaElTiempo(): void
    {
        $this->travel(1)->minutes();
    }

    private function darFicha(?Paciente $paciente = null): void
    {
        $paciente ??= Paciente::factory()->create(['centro_registro_id' => $this->centro->id]);
        app(EmisorTurnos::class)->emitir($paciente, $this->centro, $this->horario->servicio_id, null, $this->ventanilla);
        $this->pasaElTiempo();
    }

    /**
     * @return array<string, array<string, mixed>> id => fila, sin sincronizado_en
     */
    private function filas(string $tabla, bool $central = false): array
    {
        $leer = fn () => DB::table($tabla)->orderBy('id')->get()
            ->mapWithKeys(fn ($f) => [$f->id => collect((array) $f)->except(['sincronizado_en', 'creada_por', 'user_id'])->all()])
            ->all();

        return $central ? $this->enCentral($leer) : $leer();
    }

    public function test_el_centro_atiende_sin_conexion_y_al_volver_todo_llega_al_central(): void
    {
        // 1. Sin conexión: la ventanilla atiende igual y los cambios esperan en sync_outbox.
        $this->conexion = false;
        $primero = Paciente::factory()->create(['centro_registro_id' => $this->centro->id]);
        $this->darFicha($primero);
        $this->darFicha();

        $resultado = $this->sincronizar();
        $this->assertFalse($resultado['subida']['exito']);
        $this->assertSame('Sin conexión con el central.', $resultado['subida']['mensaje']);
        $pendientes = DB::table('sync_outbox')->count();
        $this->assertGreaterThanOrEqual(9, $pendientes); // centro_servicio, consultorio, personal, horario, 2 pacientes, 2 citas, 2 turnos

        // 2. Más cambios durante el corte.
        $primero->update(['celular' => '76543210']);
        $this->pasaElTiempo();

        // 3. Vuelve la conexión: todo llega al central.
        $this->conexion = true;
        $resultado = $this->sincronizar();
        $this->assertTrue($resultado['subida']['exito'], (string) $resultado['subida']['mensaje']);
        $this->assertTrue($resultado['bajada']['exito'], (string) $resultado['bajada']['mensaje']);
        $this->assertSame(0, DB::table('sync_outbox')->count());

        foreach (['pacientes', 'cit_horarios', 'personal', 'consultorios', 'cit_citas', 'cit_turnos'] as $tabla) {
            $this->assertEquals($this->filas($tabla), $this->filas($tabla, true), "La tabla {$tabla} no coincide");
        }
        $this->assertSame('76543210', $this->filas('pacientes', true)[$primero->id]['celular']);

        // En el central: el horario generó sus cupos y los de las fichas quedaron reservados.
        $this->enCentral(function () {
            $this->assertGreaterThan(0, Cupo::where('horario_id', $this->horario->id)->count());
            $cupos = Cita::pluck('cupo_id');
            $this->assertSame([EstadoCupo::Reservado], Cupo::whereIn('id', $cupos)->get()->pluck('estado')->unique()->values()->all());
            $this->assertSame(['A-001', 'A-002'], DB::table('cit_turnos')->orderBy('numero')->pluck('numero')->all());
        });

        // Y lo enviado queda marcado como sincronizado en el centro.
        $this->assertSame(0, Cita::whereNull('sincronizado_en')->count());
    }

    public function test_las_cifras_del_centro_llegan_al_central_y_se_actualizan(): void
    {
        // Etapa 11: el centro calcula las cifras de sus reportes; suben como una tabla más.
        $this->darFicha();
        $this->artisan('salud:cifras')->assertSuccessful();
        $this->assertGreaterThan(0, DB::table('cifras')->count());

        $this->assertTrue($this->sincronizar()['subida']['exito']);
        $this->assertEquals($this->filas('cifras'), $this->filas('cifras', true));

        // Al recalcular (la noche siguiente) se reemplazan, sin duplicar.
        $this->pasaElTiempo();
        $this->artisan('salud:cifras')->assertSuccessful();
        $this->assertTrue($this->sincronizar()['subida']['exito']);
        $this->assertEquals($this->filas('cifras'), $this->filas('cifras', true));
        $this->assertSame(DB::table('cifras')->count(), $this->enCentral(fn () => DB::table('cifras')->count()));
    }

    public function test_las_citas_en_linea_bajan_al_centro_y_su_uso_vuelve_al_central(): void
    {
        $this->sincronizar(); // configuración inicial del centro

        // Un paciente reserva en línea en el central (Etapa 6).
        [$citaId, $pacienteId] = $this->enCentral(function () {
            $paciente = Paciente::factory()->create(['ci' => '5550001', 'ci_complemento' => '', 'centro_registro_id' => Centro::where('codigo', 'CS-TEST')->value('id')]);
            $cupo = Cupo::where('horario_id', $this->horario->id)->whereDate('fecha', today())->where('canal', CanalCupo::Online)->orderBy('hora')->firstOrFail();
            $cita = Cita::create(['cupo_id' => $cupo->id, 'paciente_id' => $paciente->id, 'centro_id' => $cupo->centro_id, 'canal_origen' => CanalOrigen::Web, 'estado' => EstadoCita::Reservada]);
            $cupo->update(['estado' => EstadoCupo::Reservado]);

            return [$cita->id, $paciente->id];
        });

        // El centro la descarga, con su paciente, y reserva el cupo en su agenda.
        $this->assertTrue($this->sincronizar()['bajada']['exito']);
        $cita = Cita::with(['paciente', 'cupo', 'centro'])->findOrFail($citaId);
        $this->assertSame($pacienteId, $cita->paciente_id);
        $this->assertSame('5550001', $cita->paciente->ci);
        $this->assertSame(EstadoCupo::Reservado, $cita->cupo->estado);
        $this->assertSame('central', $cita->origen);
        $this->assertSame(0, DB::table('sync_outbox')->count()); // lo recibido no vuelve a subir

        // El paciente llega con su QR (sin internet): la cita pasa a la cola.
        $qr = new QrValidado(FirmaQr::datosDe($cita), FirmaQr::documentoDe($cita->paciente), $cita);
        app(CanjeadorQr::class)->canjear($qr, $this->ventanilla);

        $this->assertTrue($this->sincronizar()['subida']['exito']);
        $this->enCentral(function () use ($citaId) {
            $this->assertSame(EstadoCita::Presente, Cita::findOrFail($citaId)->estado);
            $this->assertSame(1, DB::table('cit_turnos')->where('cita_id', $citaId)->count());
        });
    }

    /**
     * Criterio de «terminado» de la Etapa 6: un paciente reserva desde el celular, la cita
     * se sincroniza al centro y se valida en ventanilla.
     */
    public function test_un_paciente_reserva_en_el_portal_y_se_valida_en_la_ventanilla(): void
    {
        $this->sincronizar(); // el central recibe los horarios del centro y genera sus cupos

        // El central tiene la misma clave de QR que el centro (salud:qr-clave --centro).
        $this->enCentral(fn () => ClaveQr::create([
            'centro_id' => Centro::where('codigo', 'CS-TEST')->value('id'),
            'clave' => config('citas.qr.clave'),
        ]));

        // En el celular: se identifica, se registra y elige un horario en línea.
        [$citaId, $qr] = $this->enCentral(function () {
            $this->get('/ficha')->assertOk();
            $this->travel(3)->seconds();
            $this->post('/ficha', ['ci' => '4433221', 'fecha_nacimiento' => '1985-09-30', 'captcha' => (string) session('captcha.portal.respuesta')])
                ->assertRedirect(route('citas.portal.registro'));
            $this->post(route('citas.portal.registrar'), [
                'nombres' => 'Teodora', 'apellido_paterno' => 'Choque', 'ci_expedido' => 'LP', 'sexo' => 'F', 'idioma' => 'es', 'acepto' => '1',
            ])->assertRedirect(route('citas.portal.reservar'));

            $cupo = Cupo::where('horario_id', $this->horario->id)->where('canal', CanalCupo::Online)->whereDate('fecha', today())->orderBy('hora')->firstOrFail();
            $this->post(route('citas.portal.guardar'), ['cupo_id' => $cupo->id])->assertRedirect();

            $cita = Cita::with(['paciente', 'cupo', 'centro'])->sole();
            $this->get(route('citas.portal.comprobante', $cita))->assertOk()->assertSee($cita->codigo_corto);

            return [$cita->id, app(FirmaQr::class)->paraCita($cita)->texto()];
        });
        $this->pasaElTiempo();

        // El centro la descarga con su paciente.
        $this->assertTrue($this->sincronizar()['bajada']['exito']);
        $cita = Cita::with('paciente')->findOrFail($citaId);
        $this->assertSame('Teodora', $cita->paciente->nombres);
        $this->assertSame(EstadoCupo::Reservado, $cita->cupo->estado);

        // En la ventanilla, sin internet: se lee el QR, se compara con el carnet y entra a la cola.
        $this->conexion = false;
        $this->actingAs($this->ventanilla)->post(route('citas.qr.validar'), ['codigo' => $qr])
            ->assertOk()->assertSee('Teodora')->assertSee('4433221');
        $this->actingAs($this->ventanilla)->post(route('citas.qr.canjear'), ['codigo' => $qr])->assertRedirect();
        $this->assertSame(EstadoCita::Presente, $cita->fresh()->estado);
        $this->assertSame('A-001', $cita->turno()->value('numero'));

        // Al volver la conexión, el central se entera.
        $this->conexion = true;
        $this->assertTrue($this->sincronizar()['subida']['exito']);
        $this->assertSame(EstadoCita::Presente, $this->enCentral(fn () => Cita::findOrFail($citaId)->estado));
    }

    public function test_un_cambio_simultaneo_se_resuelve_igual_en_los_dos_lados(): void
    {
        $paciente = Paciente::factory()->create(['centro_registro_id' => $this->centro->id, 'celular' => '70000000', 'direccion' => 'Antes']);
        $this->sincronizar();

        // Sin conexión, el centro corrige la dirección y el central cambia el celular.
        $this->conexion = false;
        $paciente->update(['direccion' => 'Calle Nueva 123']);
        $this->pasaElTiempo();
        $this->enCentral(fn () => Paciente::findOrFail($paciente->id)->update(['celular' => '79999999']));
        $this->pasaElTiempo();

        $this->conexion = true;
        $this->sincronizar();

        // Gana el dueño (el centro que lo registró) y ambos lados quedan iguales.
        $this->assertEquals($this->filas('pacientes'), $this->filas('pacientes', true));
        $this->assertSame('Calle Nueva 123', $paciente->fresh()->direccion);
        $this->assertSame('70000000', $paciente->fresh()->celular);

        $conflicto = $this->enCentral(fn () => DB::table('sync_conflictos')->sole());
        $this->assertSame('CS-TEST', $conflicto->ganador);
        $this->assertEqualsCanonicalizing(['celular', 'direccion'], json_decode($conflicto->campos, true));
    }

    public function test_si_se_pierde_la_respuesta_el_reenvio_no_duplica_nada(): void
    {
        $this->sincronizar();
        $this->darFicha();

        // El central aplica los cambios, pero el centro no recibe la respuesta.
        $this->perderRespuesta = true;
        $this->assertFalse($this->sincronizar()['subida']['exito']);
        $this->assertGreaterThan(0, DB::table('sync_outbox')->count());

        // Se reenvía: el central lo reconoce («igual») y no hay duplicados.
        $resultado = $this->sincronizar();
        $this->assertTrue($resultado['subida']['exito']);
        $this->assertSame(0, DB::table('sync_outbox')->count());
        $this->assertSame(1, $this->enCentral(fn () => DB::table('cit_citas')->count()));
        $this->assertSame(1, $this->enCentral(fn () => DB::table('cit_turnos')->count()));
        $this->assertEquals($this->filas('cit_citas'), $this->filas('cit_citas', true));
    }
}
