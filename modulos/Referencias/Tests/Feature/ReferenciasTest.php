<?php

namespace Modulos\Referencias\Tests\Feature;

use App\Enums\Profesion;
use App\Enums\Rol;
use App\Models\Centro;
use App\Models\Paciente;
use App\Models\Personal;
use App\Models\User;
use App\Support\Periodo;
use App\Support\Salud;
use App\Sync\EmisorBajada;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modulos\Referencias\Models\Referencia;
use Modulos\Referencias\Services\Derivaciones;
use Modulos\Referencias\Services\ReporteReferencias;
use RuntimeException;
use Tests\TestCase;

/**
 * Etapa 13: referencia y contrarreferencia entre centros. Solo viaja la hoja (cifrada con
 * la clave de la red) y solo la ven el centro de origen y el de destino.
 */
class ReferenciasTest extends TestCase
{
    use RefreshDatabase;

    private Centro $origen;

    private Centro $destino;

    private User $medico;

    private Personal $personal;

    private Paciente $paciente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->origen = Centro::factory()->create(['codigo' => Salud::centro()]);
        $this->destino = Centro::factory()->create();
        [$this->medico, $this->personal] = $this->profesional($this->origen);
        $this->paciente = Paciente::factory()->create(['centro_registro_id' => $this->origen->id]);
    }

    public function test_envia_la_hoja_cifrada_con_la_clave_de_la_red(): void
    {
        $this->actingAs($this->medico)
            ->post(route('referencias.store', $this->paciente), $this->datos())
            ->assertRedirect();

        $referencia = Referencia::sole();
        $this->assertSame(Referencia::ENVIADA, $referencia->estado());
        $this->assertSame('O14.1', $referencia->diagnostico_codigo);
        $this->assertSame('Preeclampsia severa', $referencia->diagnostico);
        $this->assertStringNotContainsString('Preeclampsia', DB::table('ref_referencias')->value('diagnostico'));
        $this->assertStringNotContainsString('cefalea', DB::table('ref_referencias')->value('motivo'));

        $this->get(route('referencias.show', $referencia))->assertOk()->assertSee('Cefalea intensa');
        $this->get(route('referencias.imprimir', $referencia))->assertOk()->assertSee($this->destino->nombre);
    }

    public function test_reglas_al_enviar(): void
    {
        $this->actingAs($this->medico);
        $url = route('referencias.store', $this->paciente);

        $this->post($url, $this->datos(['consentimiento' => null]))->assertSessionHasErrors('consentimiento');
        $this->post($url, $this->datos(['centro_destino_id' => null]))->assertSessionHasErrors('destino_externo');
        $this->post($url, $this->datos(['centro_destino_id' => $this->origen->id]))->assertSessionHasErrors('centro_destino_id');
        $this->destino->update(['activo' => false]);
        $this->post($url, $this->datos())->assertSessionHasErrors('centro_destino_id');
        $this->assertSame(0, Referencia::count());

        $this->post($url, $this->datos(['centro_destino_id' => null, 'destino_externo' => 'Hospital de Clínicas']))->assertRedirect();
        $this->assertTrue(Referencia::sole()->esExterna());
    }

    public function test_el_destino_recibe_y_responde(): void
    {
        $referencia = $this->enviar();
        [$medicoDestino] = $this->profesional($this->destino);

        // El origen no registra la llegada ni la contrarreferencia.
        $this->actingAs($this->medico)->post(route('referencias.recibir', $referencia))->assertSessionHasErrors('referencia');
        $this->assertSame(Referencia::ENVIADA, $referencia->fresh()->estado());

        $this->actingAs($medicoDestino)->get(route('referencias.inicio'))->assertOk()->assertSee($this->paciente->nombres);
        $this->post(route('referencias.recibir', $referencia))->assertRedirect();
        $this->assertSame(Referencia::RECIBIDA, $referencia->fresh()->estado());

        $this->post(route('referencias.responder', $referencia), ['diagnostico_codigo' => 'o14.1', 'indicaciones' => 'Control de presión semanal'])->assertRedirect();
        $referencia->refresh()->load('contrarreferencia');
        $this->assertSame(Referencia::RESPONDIDA, $referencia->estado());
        $this->assertSame('O14.1', $referencia->contrarreferencia->diagnostico_codigo);
        $this->assertSame($this->destino->id, $referencia->contrarreferencia->centro_id);
        $this->assertStringNotContainsString('presión', DB::table('ref_contrarreferencias')->value('indicaciones'));

        // Una sola contrarreferencia; ya no se puede anular.
        $this->post(route('referencias.responder', $referencia), ['indicaciones' => 'Otra'])->assertSessionHasErrors('indicaciones');
        $this->actingAs($this->medico)->post(route('referencias.anular', $referencia))->assertSessionHasErrors('referencia');
        $this->get(route('referencias.show', $referencia))->assertOk()->assertSee('Control de presión semanal');
    }

    public function test_anular_y_destino_fuera_de_la_red(): void
    {
        $referencia = $this->enviar();
        [$medicoDestino] = $this->profesional($this->destino);

        $this->actingAs($medicoDestino)->post(route('referencias.anular', $referencia))->assertSessionHasErrors('referencia');
        $this->actingAs($this->medico)->post(route('referencias.anular', $referencia))->assertRedirect();
        $this->assertSame(Referencia::ANULADA, $referencia->fresh()->estado());
        $this->actingAs($medicoDestino)->post(route('referencias.recibir', $referencia))->assertSessionHasErrors('referencia');

        // Fuera de la red: el origen registra la contrarreferencia que volvió en papel.
        $externa = app(Derivaciones::class)->enviar($this->paciente, $this->personal, $this->datos(['centro_destino_id' => null, 'destino_externo' => 'Hospital del Niño']));
        $this->actingAs($this->medico)->post(route('referencias.responder', $externa), ['indicaciones' => 'Alta con control'])->assertRedirect();
        $this->assertSame(Referencia::RESPONDIDA, $externa->fresh()->estado());
    }

    public function test_un_tercer_centro_y_otros_roles_no_la_ven(): void
    {
        $referencia = $this->enviar();
        $tercero = Centro::factory()->create();
        [$ajeno] = $this->profesional($tercero);

        $this->actingAs($ajeno);
        $this->get(route('referencias.show', $referencia))->assertForbidden();
        $this->get(route('referencias.imprimir', $referencia))->assertForbidden();
        $this->post(route('referencias.recibir', $referencia))->assertForbidden();
        $this->get(route('referencias.inicio'))->assertOk()->assertDontSee($this->paciente->nombres);

        $this->actingAs($this->usuarioCon(Rol::Admision, $this->origen))->get(route('referencias.inicio'))->assertForbidden();
        $this->actingAs($this->usuarioCon(Rol::AdminCentro, $this->origen))->get(route('referencias.show', $referencia))->assertForbidden();
        $this->actingAs($this->usuarioCon(Rol::AdminCentro, $this->origen))->get(route('referencias.reporte'))->assertOk();
    }

    public function test_baja_solo_a_los_centros_que_participan(): void
    {
        $referencia = $this->enviar();
        $contra = app(Derivaciones::class)->recibir($referencia, $this->profesional($this->destino)[1]);
        $tercero = Centro::factory()->create();

        $bajada = fn (Centro $centro) => collect(app(EmisorBajada::class)->cambios($centro, null)['cambios']);

        $alDestino = $bajada($this->destino);
        $this->assertSame([$referencia->id], $alDestino->where('entidad', 'ref_referencias')->pluck('id')->all());
        $this->assertSame([$contra->id], $alDestino->where('entidad', 'ref_contrarreferencias')->pluck('id')->all());
        $this->assertContains($this->paciente->id, $alDestino->where('entidad', 'pacientes')->pluck('id')->all());
        $this->assertArrayNotHasKey('personal_id', $alDestino->firstWhere('id', $referencia->id)['datos']);

        $alOrigen = $bajada($this->origen);
        $this->assertSame([], $alOrigen->where('entidad', 'ref_referencias')->pluck('id')->all());
        $this->assertSame([$contra->id], $alOrigen->where('entidad', 'ref_contrarreferencias')->pluck('id')->all());

        $this->assertSame(0, $bajada($tercero)->whereIn('entidad', ['ref_referencias', 'ref_contrarreferencias'])->count());
    }

    public function test_reporte_y_clave_de_la_red(): void
    {
        $derivaciones = app(Derivaciones::class);
        $respondida = $this->enviar();
        $derivaciones->responder($respondida, $this->profesional($this->destino)[1], ['indicaciones' => 'Alta']);
        $this->enviar(['prioridad' => 'programada']);
        $derivaciones->anular($this->enviar(), $this->personal);

        $datos = app(ReporteReferencias::class)->cifras($this->origen->id, Periodo::entre(today()->startOfMonth()->toDateString(), today()->toDateString()));
        $this->assertSame(2, $datos['enviadas']['total']);
        $this->assertSame(1, $datos['enviadas']['respondidas']);
        $this->assertEquals(['urgente' => 1, 'programada' => 1], $datos['enviadas']['por_prioridad']);
        $this->assertSame(0, $datos['recibidas']['total']);

        $delDestino = app(ReporteReferencias::class)->cifras($this->destino->id, Periodo::entre(today()->startOfMonth()->toDateString(), today()->toDateString()));
        $this->assertSame(['total' => 2, 'sin_llegar' => 1, 'respondidas' => 1], $delDestino['recibidas']);

        $this->actingAs($this->medico)->get(route('referencias.reporte'))->assertOk()->assertDontSee($this->paciente->nombres);

        config(['salud.red_clave' => null]);
        $this->expectException(RuntimeException::class);
        $this->enviar();
    }

    /** @return array<string, mixed> */
    private function datos(array $cambios = []): array
    {
        return [
            'centro_destino_id' => $this->destino->id,
            'servicio_destino' => 'Ginecología',
            'prioridad' => 'urgente',
            'motivo' => 'Cefalea intensa y presión alta en gestante de 34 semanas',
            'diagnostico_codigo' => ' o14.1 ',
            'diagnostico' => 'Preeclampsia severa',
            'presion_sistolica' => 165,
            'presion_diastolica' => 110,
            'consentimiento' => '1',
            ...$cambios,
        ];
    }

    private function enviar(array $cambios = []): Referencia
    {
        return app(Derivaciones::class)->enviar($this->paciente, $this->personal, $this->datos($cambios));
    }

    /** @return array{0: User, 1: Personal} */
    private function profesional(Centro $centro): array
    {
        $usuario = $this->usuarioCon(Rol::Medico, $centro);
        $personal = Personal::factory()->create(['centro_id' => $centro->id, 'user_id' => $usuario->id, 'profesion' => Profesion::Medico]);

        return [$usuario, $personal];
    }
}
