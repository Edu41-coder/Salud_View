<?php

namespace Tests\Feature\Sync;

use App\Enums\Rol;
use App\Models\Centro;
use App\Models\Consultorio;
use App\Models\Paciente;
use App\Models\Servicio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modulos\Citas\Enums\CanalCupo;
use Modulos\Citas\Enums\CanalOrigen;
use Modulos\Citas\Enums\EstadoCita;
use Modulos\Citas\Models\Cita;
use Modulos\Citas\Models\Cupo;
use Modulos\Citas\Models\Horario;
use Modulos\Citas\Services\GeneradorCupos;
use Tests\TestCase;

/**
 * API /api/v1/sync del central: token por centro y cada centro solo ve y escribe lo suyo.
 */
class ApiSyncTest extends TestCase
{
    use RefreshDatabase;

    private Centro $centro;

    private Centro $otro;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        config(['salud.modo' => 'central', 'salud.centro' => null]);
        $this->centro = Centro::factory()->create(['codigo' => 'CS-100']);
        $this->otro = Centro::factory()->create(['codigo' => 'CS-200']);
        $this->artisan('salud:sync-token', ['centro' => 'CS-100'])->assertSuccessful();
        $this->token = $this->centro->createToken('sync', ['sync'])->plainTextToken;
    }

    /**
     * @param  array<string, mixed>  $fila
     */
    private function cambio(string $entidad, array $fila, string $operacion = 'guardar'): array
    {
        return ['entidad' => $entidad, 'id' => $fila['id'], 'operacion' => $operacion, 'base' => null, 'datos' => $fila];
    }

    private function subir(array $cambios)
    {
        return $this->withToken($this->token)->postJson('/api/v1/sync/subir', ['cambios' => $cambios]);
    }

    public function test_sin_token_o_con_un_token_revocado_no_hay_acceso(): void
    {
        $this->postJson('/api/v1/sync/subir', ['cambios' => []])->assertUnauthorized();
        $this->withToken('1|inventado')->getJson('/api/v1/sync/bajar')->assertUnauthorized();

        $this->artisan('salud:sync-token', ['centro' => 'CS-100', '--revocar' => true])->assertSuccessful();
        $this->withToken($this->token)->getJson('/api/v1/sync/bajar')->assertUnauthorized();
    }

    public function test_la_api_solo_existe_en_el_central(): void
    {
        config(['salud.modo' => 'local', 'salud.centro' => 'CS-100']);

        $this->withToken($this->token)->getJson('/api/v1/sync/bajar')->assertNotFound();
        // Sin token tampoco revela que la ruta existe (404, no 401).
        $this->getJson('/api/v1/sync/bajar')->assertNotFound();
    }

    public function test_un_centro_solo_puede_escribir_lo_suyo(): void
    {
        $propio = Consultorio::factory()->make(['centro_id' => $this->centro->id])->toArray() + ['id' => '01a2b3c4-0000-7000-8000-000000000001', 'origen' => 'CS-100', 'created_at' => now()->format('Y-m-d H:i:s'), 'updated_at' => now()->format('Y-m-d H:i:s')];
        $ajeno = ['id' => '01a2b3c4-0000-7000-8000-000000000002', 'centro_id' => $this->otro->id] + $propio;
        $servicio = ['id' => '01a2b3c4-0000-7000-8000-000000000003', 'codigo' => 'XX', 'nombre' => 'Falso', 'activo' => 1, 'origen' => 'CS-100', 'created_at' => $propio['created_at'], 'updated_at' => $propio['updated_at']];

        $resultados = $this->subir([
            $this->cambio('consultorios', $propio),
            $this->cambio('consultorios', $ajeno),
            $this->cambio('servicios', $servicio),
            $this->cambio('usuarios', ['id' => '01a2b3c4-0000-7000-8000-000000000004']),
        ])->assertOk()->json('resultados');

        $this->assertSame(['aplicado', 'rechazado', 'rechazado', 'rechazado'], array_column($resultados, 'resultado'));
        $this->assertSame(['otro-centro', 'entidad-no-permitida', 'entidad-no-permitida'], array_column(array_slice($resultados, 1), 'error'));
        $this->assertTrue(Consultorio::whereKey($propio['id'])->exists());
        $this->assertFalse(Consultorio::whereKey($ajeno['id'])->exists());
        $this->assertSame(1, DB::table('sync_log')->where('centro', 'CS-100')->where('tipo', 'subida')->count());
    }

    public function test_un_centro_no_puede_sobrescribir_un_registro_de_otro(): void
    {
        $deOtro = Consultorio::factory()->create(['centro_id' => $this->otro->id]);
        $fila = ['centro_id' => $this->centro->id] + (array) DB::table('consultorios')->where('id', $deOtro->id)->first();

        $this->subir([$this->cambio('consultorios', $fila)])->assertJsonPath('resultados.0.error', 'otro-centro');
        $this->assertSame($this->otro->id, $deOtro->fresh()->centro_id);
    }

    public function test_bajada_trae_el_catalogo_y_las_citas_del_centro_con_sus_pacientes(): void
    {
        $servicio = Servicio::factory()->create();
        $horario = Horario::factory()->create(['centro_id' => $this->centro->id, 'servicio_id' => $servicio->id, 'dia_semana' => today()->addDay()->dayOfWeekIso, 'vigente_desde' => today()->subWeek()->toDateString()]);
        $horarioOtro = Horario::factory()->create(['centro_id' => $this->otro->id, 'dia_semana' => today()->addDay()->dayOfWeekIso, 'vigente_desde' => today()->subWeek()->toDateString()]);
        app(GeneradorCupos::class)->generar($this->centro, today(), 2);
        app(GeneradorCupos::class)->generar($this->otro, today(), 2);

        $paciente = Paciente::factory()->create();
        $ajeno = Paciente::factory()->create();
        $cita = $this->citaEnLinea($horario, $paciente);
        $this->citaEnLinea($horarioOtro, $ajeno);

        $this->travel(10)->minutes();
        $respuesta = $this->withToken($this->token)->getJson('/api/v1/sync/bajar')->assertOk();
        $porEntidad = collect($respuesta->json('cambios'))->groupBy('entidad')->map(fn ($c) => $c->pluck('id')->all());

        // Todos los centros: el directorio de la red (destinos de referencias, carnet compartido).
        $this->assertEqualsCanonicalizing(Centro::pluck('id')->all(), $porEntidad['centros']);
        $this->assertContains($servicio->id, $porEntidad['servicios']);
        $this->assertSame([$cita->id], $porEntidad['cit_citas']);
        $this->assertSame([$paciente->id], $porEntidad['pacientes']);
        $this->assertArrayNotHasKey('creada_por', collect($respuesta->json('cambios'))->firstWhere('entidad', 'cit_citas')['datos']);
        $this->assertSame($cita->cupo_id, collect($respuesta->json('cambios'))->firstWhere('entidad', 'cit_citas')['adjuntos']['cupo']['id']);

        // Con el cursor solo llega lo que cambió después (con su paciente).
        $this->travel(10)->minutes();
        $cita->update(['estado' => EstadoCita::Confirmada]);
        $siguiente = $this->withToken($this->token)->getJson('/api/v1/sync/bajar?desde='.urlencode($respuesta->json('cursor')))->json('cambios');
        $this->assertSame(['pacientes' => [$paciente->id], 'cit_citas' => [$cita->id]], collect($siguiente)->groupBy('entidad')->map(fn ($c) => $c->pluck('id')->all())->all());
    }

    private function citaEnLinea(Horario $horario, Paciente $paciente): Cita
    {
        $cupo = Cupo::where('horario_id', $horario->id)->where('canal', CanalCupo::Online)->orderBy('fecha')->orderBy('hora')->firstOrFail();

        return Cita::create([
            'cupo_id' => $cupo->id, 'paciente_id' => $paciente->id, 'centro_id' => $horario->centro_id,
            'canal_origen' => CanalOrigen::Web, 'estado' => EstadoCita::Reservada,
        ]);
    }

    public function test_panel_del_central(): void
    {
        $this->actingAs($this->usuarioCon(Rol::AdminCentral))
            ->get(route('sincronizacion.index'))
            ->assertOk()
            ->assertSee('CS-100')
            ->assertSee('Configurado')
            ->assertSee('Sin token');
    }
}
