<?php

namespace Tests\Feature\Sync;

use App\Models\Centro;
use App\Models\Consultorio;
use App\Models\Paciente;
use App\Models\Servicio;
use App\Sync\ReceptorSync;
use App\Sync\RegistroSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modulos\Citas\Models\Feriado;
use Ramsey\Uuid\Uuid;
use Tests\TestCase;

/**
 * Bandeja de salida (sync_outbox), ids deterministas y reglas para aplicar lo recibido.
 * Servidor local CS-TEST: lo que llega viene del central.
 */
class ReceptorTest extends TestCase
{
    use RefreshDatabase;

    private function receptor(): ReceptorSync
    {
        return app(ReceptorSync::class);
    }

    private function entidad(string $nombre)
    {
        return app(RegistroSync::class)->get($nombre);
    }

    /**
     * @return array<string, mixed>
     */
    private function fila(Paciente $paciente): array
    {
        return (array) DB::table('pacientes')->where('id', $paciente->id)->first();
    }

    // --- Bandeja de salida ------------------------------------------------------------------

    public function test_cada_cambio_queda_anotado_una_sola_vez(): void
    {
        $paciente = Paciente::factory()->create();
        $paciente->update(['celular' => '71234567']);
        $paciente->update(['direccion' => 'Calle 1']);

        $pendiente = DB::table('sync_outbox')->where('entidad', 'pacientes')->sole();
        $this->assertSame($paciente->id, $pendiente->entidad_id);
        $this->assertSame('guardar', $pendiente->operacion);
        $this->assertSame(3, (int) $pendiente->version);

        // Lo que no sube al central (servicios: es del central) no se anota.
        Servicio::factory()->create();
        $this->assertSame(0, DB::table('sync_outbox')->where('entidad', 'servicios')->count());
    }

    public function test_el_borrado_logico_viaja_como_un_cambio(): void
    {
        $consultorio = Consultorio::factory()->create();
        DB::table('sync_outbox')->delete();

        $consultorio->delete();

        $this->assertSame('guardar', DB::table('sync_outbox')->where('entidad_id', $consultorio->id)->value('operacion'));
    }

    public function test_la_bandeja_no_guarda_datos_personales(): void
    {
        Paciente::factory()->create(['ci' => '7766554', 'nombres' => 'Zenobia']);

        $contenido = json_encode(DB::table('sync_outbox')->get());
        $this->assertStringNotContainsString('7766554', $contenido);
        $this->assertStringNotContainsString('Zenobia', $contenido);
    }

    // --- Ids deterministas --------------------------------------------------------------

    public function test_centros_servicios_y_feriados_tienen_el_mismo_id_en_todas_las_instalaciones(): void
    {
        $centro = Centro::factory()->create(['codigo' => 'CS-777']);
        $servicio = Servicio::factory()->create(['codigo' => 'NUTX']);
        $feriado = Feriado::create(['fecha' => '2027-08-06', 'descripcion' => 'Día de la Patria', 'departamento' => null]);

        $this->assertSame(Uuid::uuid5(Uuid::NAMESPACE_URL, 'salud-view:centro:CS-777')->toString(), $centro->id);
        $this->assertSame(Uuid::uuid5(Uuid::NAMESPACE_URL, 'salud-view:servicio:NUTX')->toString(), $servicio->id);
        $this->assertSame(Uuid::uuid5(Uuid::NAMESPACE_URL, 'salud-view:feriado:2027-08-06:nacional')->toString(), $feriado->id);
    }

    public function test_un_paciente_con_ci_tiene_el_mismo_id_en_todos_los_centros_sin_revelar_el_ci(): void
    {
        $paciente = Paciente::factory()->create(['ci' => '4455667', 'ci_complemento' => '1a']);

        $this->assertSame(Paciente::idPara('4455667', '1A', config('salud.red_clave')), $paciente->id);
        $this->assertStringNotContainsString('4455667', $paciente->id);
        $this->assertNotSame($paciente->id, Paciente::idPara('4455667', '1A', 'otra-clave-de-otra-red-0123456789'));

        // Sin documento, o sin clave de red, el id es aleatorio.
        $sinCi = Paciente::factory()->sinDocumento()->create();
        $this->assertSame('7', $sinCi->id[14]);
        config(['salud.red_clave' => null]);
        $this->assertSame('7', Paciente::factory()->create()->id[14]);
    }

    // --- Reglas al aplicar -----------------------------------------------------------------

    public function test_inserta_un_registro_nuevo_y_queda_sincronizado(): void
    {
        $paciente = Paciente::factory()->create();
        $datos = $this->fila($paciente);
        $paciente->forceDelete();

        $resultado = $this->receptor()->aplicar($this->entidad('pacientes'), 'guardar', $datos['id'], $datos, null, 'central');

        $this->assertSame('aplicado', $resultado['resultado']);
        $this->assertSame($datos['updated_at'], DB::table('pacientes')->where('id', $datos['id'])->value('sincronizado_en'));
    }

    public function test_lo_repetido_o_antiguo_no_cambia_nada(): void
    {
        $paciente = Paciente::factory()->create(['origen' => 'central']);
        DB::table('sync_outbox')->delete();
        DB::table('pacientes')->where('id', $paciente->id)->update(['sincronizado_en' => $paciente->updated_at]);
        $datos = $this->fila($paciente);

        $this->assertSame('igual', $this->receptor()->aplicar($this->entidad('pacientes'), 'guardar', $paciente->id, $datos, null, 'central')['resultado']);

        $viejo = ['nombres' => 'Viejo', 'updated_at' => '2020-01-01 00:00:00'] + $datos;
        $this->assertSame('antiguo', $this->receptor()->aplicar($this->entidad('pacientes'), 'guardar', $paciente->id, $viejo, null, 'central')['resultado']);
        $this->assertNotSame('Viejo', $paciente->fresh()->nombres);
    }

    public function test_aplica_la_version_nueva_si_aqui_no_cambio(): void
    {
        $paciente = Paciente::factory()->create(['origen' => 'central']);
        DB::table('sync_outbox')->delete();
        DB::table('pacientes')->where('id', $paciente->id)->update(['sincronizado_en' => $paciente->updated_at]);

        $nuevo = ['celular' => '79999999', 'updated_at' => now()->addMinute()->format('Y-m-d H:i:s')] + $this->fila($paciente);
        $this->assertSame('aplicado', $this->receptor()->aplicar($this->entidad('pacientes'), 'guardar', $paciente->id, $nuevo, null, 'central')['resultado']);

        $this->assertSame('79999999', $paciente->fresh()->celular);
        // Escrito directo en la tabla: no vuelve a la bandeja de salida.
        $this->assertSame(0, DB::table('sync_outbox')->count());
    }

    public function test_cambio_simultaneo_gana_el_dueno_y_se_anotan_solo_los_campos(): void
    {
        // Paciente creado en este centro (dueño) y con un cambio local sin enviar.
        $paciente = Paciente::factory()->create(['celular' => '71111111']);
        $paciente->update(['celular' => '72222222']);
        $delCentral = ['celular' => '73333333', 'updated_at' => now()->addMinute()->format('Y-m-d H:i:s')] + $this->fila($paciente);

        $resultado = $this->receptor()->aplicar($this->entidad('pacientes'), 'guardar', $paciente->id, $delCentral, null, 'central');

        $this->assertSame('conflicto', $resultado['resultado']);
        $this->assertSame('72222222', $paciente->fresh()->celular);
        $this->assertSame('72222222', $resultado['datos']['celular']); // la versión ganadora, para el otro lado

        $conflicto = DB::table('sync_conflictos')->sole();
        $this->assertSame(['celular'], json_decode($conflicto->campos, true));
        $this->assertSame('CS-TEST', $conflicto->ganador);
        $this->assertStringNotContainsString('7333', json_encode($conflicto));
    }

    public function test_cambio_simultaneo_en_un_registro_del_central_gana_el_central(): void
    {
        $paciente = Paciente::factory()->create(['origen' => 'central', 'celular' => '71111111']);
        $paciente->update(['celular' => '72222222']);
        $delCentral = ['celular' => '73333333', 'updated_at' => now()->addMinute()->format('Y-m-d H:i:s')] + $this->fila($paciente);

        $this->assertSame('aplicado', $this->receptor()->aplicar($this->entidad('pacientes'), 'guardar', $paciente->id, $delCentral, null, 'central')['resultado']);

        $this->assertSame('73333333', $paciente->fresh()->celular);
        $this->assertSame('central', DB::table('sync_conflictos')->sole()->ganador);
    }

    public function test_un_error_de_la_base_no_expone_datos(): void
    {
        $datos = $this->fila(Paciente::factory()->create());
        $datos['id'] = '01a2b3c4-0000-7000-8000-00000000abcd';
        $datos['centro_registro_id'] = '01a2b3c4-0000-7000-8000-00000000ffff'; // centro inexistente

        $resultado = $this->receptor()->aplicar($this->entidad('pacientes'), 'guardar', $datos['id'], $datos, null, 'central');

        $this->assertSame('error', $resultado['resultado']);
        $this->assertMatchesRegularExpression('/^(sql-\d+|duplicado)$/', $resultado['error']);
    }
}
