<?php

namespace Modulos\Citas\Tests\Feature;

use App\Enums\Rol;
use App\Models\Centro;
use App\Models\CentroServicio;
use App\Models\Paciente;
use App\Models\User;
use App\Support\Salud;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modulos\Citas\Enums\CanalCupo;
use Modulos\Citas\Enums\CanalOrigen;
use Modulos\Citas\Enums\EstadoCita;
use Modulos\Citas\Enums\EstadoCupo;
use Modulos\Citas\Exceptions\QrRechazado;
use Modulos\Citas\Exceptions\QrRequiereDocumento;
use Modulos\Citas\Models\Cita;
use Modulos\Citas\Models\Cupo;
use Modulos\Citas\Models\Horario;
use Modulos\Citas\Models\QrUsado;
use Modulos\Citas\Models\Turno;
use Modulos\Citas\Services\GeneradorCupos;
use Modulos\Citas\Services\Qr\ClavesQr;
use Modulos\Citas\Services\Qr\DatosQr;
use Modulos\Citas\Services\Qr\FirmaQr;
use Modulos\Citas\Services\Qr\ValidadorQr;
use Modulos\Citas\Services\ReservadorCitas;
use Tests\TestCase;

/**
 * QR firmado: firma, validación sin internet (cita sincronizada y sin sincronizar),
 * código corto, uso único y reservas. Fecha fija: lunes 4 de enero de 2027, 06:30.
 */
class QrTest extends TestCase
{
    use RefreshDatabase;

    private Centro $centro;

    private Horario $horario;

    private User $admision;

    private Paciente $paciente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2027-01-04 06:30'));

        // El servidor local de las pruebas es el centro CS-TEST (phpunit.xml).
        $this->centro = Centro::factory()->create(['codigo' => Salud::centro()]);
        $this->horario = Horario::factory()->create(['centro_id' => $this->centro->id, 'dia_semana' => 1, 'vigente_desde' => '2027-01-01']);
        CentroServicio::create(['centro_id' => $this->centro->id, 'servicio_id' => $this->horario->servicio_id, 'prefijo_turno' => 'A', 'activo' => true]);
        app(GeneradorCupos::class)->generar($this->centro, today(), 8);

        $this->admision = $this->usuarioCon(Rol::Admision, $this->centro);
        $this->paciente = Paciente::factory()->create(['ci' => '7845123', 'ci_complemento' => '1B', 'apellido_paterno' => 'Huarachi']);
    }

    private function reservar(?string $fecha = null, ?Paciente $paciente = null): Cita
    {
        $cupo = Cupo::whereDate('fecha', $fecha ?? today())->where('canal', CanalCupo::Presencial)->where('estado', EstadoCupo::Libre)->orderBy('hora')->firstOrFail();

        return app(ReservadorCitas::class)->reservar($paciente ?? $this->paciente, $this->centro, $cupo->id, CanalOrigen::Telefono, null, $this->admision);
    }

    private function qrDe(Cita $cita): string
    {
        return app(FirmaQr::class)->paraCita($cita->load(['paciente', 'cupo', 'centro']))->texto();
    }

    private function validar(string $texto, ?string $documento = null)
    {
        return app(ValidadorQr::class)->validar($texto, $this->centro, $documento);
    }

    /**
     * Firma un QR con datos arbitrarios, como lo haría el central para una cita que este
     * centro todavía no recibió.
     */
    private function qrAjeno(string $documento, ?string $fecha = null, ?string $clave = null): DatosQr
    {
        $datos = new DatosQr('01a2b3c4-0000-7000-8000-000000000001', $this->centro->codigo, $fecha ?? today()->toDateString(), '08:00');

        return $datos->conFirma(FirmaQr::firmar($datos, $documento, ClavesQr::decodificar($clave ?? config('citas.qr.clave'))));
    }

    private function rechaza(callable $accion, string $mensaje): void
    {
        try {
            $accion();
            $this->fail('Se esperaba un rechazo.');
        } catch (QrRechazado $e) {
            $this->assertStringContainsString($mensaje, $e->getMessage());
        }
    }

    // --- Pruebas exigidas en CLAUDE.md -------------------------------------------------

    public function test_qr_valido_sin_datos_personales(): void
    {
        $cita = $this->reservar();
        $texto = $this->qrDe($cita);

        $this->assertMatchesRegularExpression('/^SV1\|[0-9a-f-]{36}\|CS-TEST\|2027-01-04\|08:\d\d\|[A-Za-z0-9_-]{16}$/', $texto);
        $this->assertStringNotContainsString('7845123', $texto);

        $qr = $this->validar($texto);
        $this->assertTrue($qr->sincronizada());
        $this->assertSame($cita->id, $qr->cita->id);
    }

    public function test_campo_alterado(): void
    {
        $partes = explode('|', $this->qrDe($this->reservar()));

        foreach ([3 => '2027-01-04', 4 => '09:00'] as $i => $valor) {
            $alterado = $partes;
            $alterado[$i] = $valor === $partes[$i] ? '2027-01-05' : $valor;
            $this->rechaza(fn () => $this->validar(implode('|', $alterado)), $i === 4 ? 'no coincide' : '');
        }

        // Una cita no sincronizada con la hora cambiada: la firma ya no coincide con el CI.
        $ajeno = $this->qrAjeno('78451231B');
        $alterado = new DatosQr($ajeno->citaId, $ajeno->centro, $ajeno->fecha, '10:00', $ajeno->firma);
        $this->expectException(QrRequiereDocumento::class);
        $this->validar($alterado->texto(), '7845123-1B');
    }

    public function test_firma_alterada(): void
    {
        $texto = $this->qrDe($this->reservar());
        $firma = substr($texto, -16);
        $otra = ($firma[0] === 'A' ? 'B' : 'A').substr($firma, 1);

        $this->rechaza(fn () => $this->validar(substr($texto, 0, -16).$otra), 'firma no coincide');
    }

    public function test_ci_equivocado(): void
    {
        $qr = $this->qrAjeno('7845123-1B');

        $this->assertFalse($this->validar($qr->texto(), '7845123 1b')->sincronizada()); // mismo CI, otra forma de escribirlo

        $this->expectException(QrRequiereDocumento::class);
        $this->expectExceptionMessage('no corresponde');
        $this->validar($qr->texto(), '7845124-1B');
    }

    public function test_otro_centro(): void
    {
        $partes = explode('|', $this->qrAjeno('7845123')->texto());
        $partes[2] = 'CS-999';

        $this->rechaza(fn () => $this->validar(implode('|', $partes), '7845123'), 'otro centro (CS-999)');
    }

    public function test_otra_fecha(): void
    {
        $manana = $this->reservar('2027-01-11');
        $this->rechaza(fn () => $this->validar($this->qrDe($manana)), 'no para hoy');
        $this->rechaza(fn () => $this->validar($this->qrAjeno('7845123', '2027-01-01')->texto(), '7845123'), 'ya pasó');
    }

    public function test_qr_ya_usado(): void
    {
        $texto = $this->qrDe($this->reservar());

        $this->actingAs($this->admision)->post(route('citas.qr.canjear'), ['codigo' => $texto])->assertSessionHasNoErrors();
        $this->actingAs($this->admision)->post(route('citas.qr.canjear'), ['codigo' => $texto])->assertSessionHasErrors('qr');

        $this->assertSame(1, Turno::count());
        $this->assertSame(1, QrUsado::count());
    }

    public function test_clave_equivocada(): void
    {
        $qr = $this->qrAjeno('7845123', clave: ClavesQr::generar());

        $this->expectException(QrRequiereDocumento::class);
        $this->validar($qr->texto(), '7845123');
    }

    // --- Rotación de claves y formato --------------------------------------------------

    public function test_tras_rotar_la_clave_los_qr_entregados_siguen_valiendo(): void
    {
        $texto = $this->qrDe($this->reservar());

        config(['citas.qr.clave_anterior' => config('citas.qr.clave'), 'citas.qr.clave' => ClavesQr::generar()]);
        $this->assertTrue($this->validar($texto)->sincronizada());

        config(['citas.qr.clave_anterior' => null]);
        $this->rechaza(fn () => $this->validar($texto), 'firma no coincide');
    }

    public function test_formatos_invalidos(): void
    {
        $this->rechaza(fn () => $this->validar('https://ejemplo.com|x'), 'no es un QR de cita');
        $this->rechaza(fn () => $this->validar('SV9|a|b|c|d|e'), 'Versión de QR no admitida');
        $this->rechaza(fn () => $this->validar('SV1|no-es-uuid|CS-TEST|2027-01-04|08:00|AAAAAAAAAAAAAAAA'), 'dañado');
    }

    // --- Ventanilla ----------------------------------------------------------------------

    /**
     * Criterio de "terminado" de la Etapa 4, caso 1: cita sincronizada.
     */
    public function test_ventanilla_valida_una_cita_sincronizada_y_da_turno(): void
    {
        $cita = $this->reservar();
        $texto = $this->qrDe($cita);

        $this->actingAs($this->admision)->post(route('citas.qr.validar'), ['codigo' => $texto])
            ->assertOk()
            ->assertSee($this->paciente->nombre_completo)
            ->assertSee('7845123-1B');

        $this->actingAs($this->admision)->post(route('citas.qr.canjear'), ['codigo' => $texto])
            ->assertRedirect(route('citas.ventanilla.emitido', Turno::sole()));

        $this->assertSame(EstadoCita::Presente, $cita->fresh()->estado);
        $this->assertSame($cita->id, Turno::sole()->cita_id);
        $this->assertSame('A-001', Turno::sole()->numero);
        $this->assertSame(['qr', false, $this->admision->id], [QrUsado::sole()->metodo, QrUsado::sole()->ci_escrito, QrUsado::sole()->validado_por]);
    }

    public function test_codigo_corto(): void
    {
        $cita = $this->reservar();
        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{4}-[0-9A-HJKMNP-TV-Z]{4}$/', $cita->codigo_corto);

        // Se acepta en minúsculas, sin guion y con O en lugar de 0.
        $escrito = strtr(strtolower(str_replace('-', '', $cita->codigo_corto)), ['0' => 'o']);
        $this->assertSame($cita->id, $this->validar($escrito)->cita->id);

        $this->actingAs($this->admision)->post(route('citas.qr.canjear'), ['codigo' => $escrito])->assertSessionHasNoErrors();
        $this->assertSame('codigo', QrUsado::sole()->metodo);
        $this->rechaza(fn () => $this->validar($cita->codigo_corto), 'ya fue usado');
        $this->rechaza(fn () => $this->validar('ZZZZ-ZZZZ'), 'No hay ninguna cita');
    }

    /**
     * Criterio de "terminado" de la Etapa 4, caso 2: la cita no llegó por la sincronización.
     */
    public function test_ventanilla_valida_una_cita_no_sincronizada_con_el_ci_del_carnet(): void
    {
        $texto = $this->qrAjeno('7845123-1B')->texto();

        $this->actingAs($this->admision)->post(route('citas.qr.validar'), ['codigo' => $texto])
            ->assertOk()->assertSee('CI del carnet físico');

        $this->actingAs($this->admision)->post(route('citas.qr.validar'), ['codigo' => $texto, 'documento' => '9999999'])
            ->assertOk()->assertSee('no corresponde');

        $this->actingAs($this->admision)->post(route('citas.qr.validar'), ['codigo' => $texto, 'documento' => '7845123-1B'])
            ->assertOk()->assertSee('Firma correcta')->assertSee($this->paciente->nombre_completo);

        $this->actingAs($this->admision)->post(route('citas.qr.canjear'), [
            'codigo' => $texto, 'documento' => '7845123-1B',
            'paciente_id' => $this->paciente->id, 'servicio_id' => $this->horario->servicio_id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        // Se crea con el mismo id que en el central, en el cupo de su hora.
        $cita = Cita::with('cupo')->findOrFail('01a2b3c4-0000-7000-8000-000000000001');
        $this->assertSame('08:00:00', $cita->cupo->hora);
        $this->assertSame(EstadoCita::Presente, $cita->estado);
        $this->assertSame(1, Turno::count());
        $this->assertTrue(QrUsado::sole()->ci_escrito);

        // Otro paciente no puede usar esa cita.
        $otro = Paciente::factory()->create();
        $this->actingAs($this->admision)->post(route('citas.qr.canjear'), [
            'codigo' => $texto, 'documento' => '7845123-1B', 'paciente_id' => $otro->id, 'servicio_id' => $this->horario->servicio_id,
        ])->assertSessionHasErrors('qr');
    }

    // --- Reservas ------------------------------------------------------------------------

    public function test_reserva_desde_ventanilla_con_comprobante(): void
    {
        $cupo = Cupo::whereDate('fecha', '2027-01-11')->where('canal', CanalCupo::Presencial)->orderBy('hora')->firstOrFail();

        $this->actingAs($this->admision)->get(route('citas.reservas.create', [$this->paciente, 'servicio_id' => $this->horario->servicio_id]))
            ->assertOk()->assertSee(substr($cupo->hora, 0, 5));

        $this->actingAs($this->admision)->post(route('citas.reservas.store', $this->paciente), ['cupo_id' => $cupo->id, 'canal_origen' => 'telefono'])
            ->assertRedirect(route('citas.reservas.comprobante', Cita::sole()));

        $this->assertSame(EstadoCupo::Reservado, $cupo->fresh()->estado);
        $comprobante = $this->actingAs($this->admision)->get(route('citas.reservas.comprobante', Cita::sole()))
            ->assertOk()->assertSee(Cita::sole()->codigo_corto)->assertSee('<svg', false)->getContent();
        $this->assertStringNotContainsString('7845123', $comprobante);
        $this->assertStringNotContainsString($this->paciente->apellido_paterno, $comprobante);

        // Las reservas no usan cupos en línea (son del servidor central).
        $online = Cupo::where('canal', CanalCupo::Online)->firstOrFail();
        $this->actingAs($this->admision)->post(route('citas.reservas.store', Paciente::factory()->create()), ['cupo_id' => $online->id, 'canal_origen' => 'telefono'])
            ->assertSessionHasErrors('turno');

        // Cancelar devuelve el cupo.
        $this->actingAs($this->admision)->post(route('citas.reservas.cancelar', Cita::sole()))->assertRedirect();
        $this->assertSame(EstadoCupo::Libre, $cupo->fresh()->estado);
        $this->assertSame(EstadoCita::Cancelada, Cita::sole()->estado);
    }

    public function test_acceso_por_rol(): void
    {
        $cita = $this->reservar();
        $medico = $this->usuarioCon(Rol::Medico, $this->centro);

        $this->actingAs($medico)->get(route('citas.qr.index'))->assertForbidden();
        $this->actingAs($medico)->get(route('citas.reservas.index'))->assertForbidden();
        $this->actingAs($this->usuarioCon(Rol::Admision, Centro::factory()->create()))
            ->get(route('citas.reservas.comprobante', $cita))->assertForbidden();
    }
}
