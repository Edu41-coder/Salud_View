<?php

namespace Modulos\Vacunas\Tests\Feature;

use App\Enums\Departamento;
use App\Enums\Profesion;
use App\Enums\Rol;
use App\Enums\Sexo;
use App\Models\Centro;
use App\Models\Notificacion;
use App\Models\Paciente;
use App\Models\Personal;
use App\Models\User;
use App\Support\Periodo;
use App\Support\Salud;
use App\Sync\EmisorBajada;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Modulos\Vacunas\database\seeders\EsquemaSeeder;
use Modulos\Vacunas\Models\Dosis;
use Modulos\Vacunas\Models\EsquemaDosis;
use Modulos\Vacunas\Services\Carnet;
use Modulos\Vacunas\Services\ImportadorEsquema;
use Modulos\Vacunas\Services\RecordatorioVacunas;
use Modulos\Vacunas\Services\ReporteVacunas;
use Modulos\Vacunas\Services\Vacunacion;
use Tests\TestCase;

/**
 * Etapa 13: módulo Vacunas. Carnet según el esquema, seguimiento de atrasadas, reporte y
 * dosis compartidas con los centros del municipio.
 */
class VacunasTest extends TestCase
{
    use RefreshDatabase;

    private Centro $centro;

    private User $enfermera;

    private Personal $personal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(EsquemaSeeder::class);
        $this->centro = Centro::factory()->create(['codigo' => Salud::centro(), 'departamento' => Departamento::LaPaz, 'municipio' => 'El Alto']);
        $this->enfermera = $this->usuarioCon(Rol::Enfermeria, $this->centro);
        $this->personal = Personal::factory()->create(['centro_id' => $this->centro->id, 'user_id' => $this->enfermera->id, 'profesion' => Profesion::Enfermeria]);
    }

    public function test_registra_dosis_y_el_carnet_muestra_lo_que_falta(): void
    {
        $nino = $this->nino(130);

        $this->actingAs($this->enfermera)
            ->post(route('vacunas.dosis.store', $nino), ['dosis_id' => $this->esquema('BCG', 1), 'fecha' => today()->subDays(129)->toDateString(), 'externa' => '1'])
            ->assertRedirect(route('vacunas.carnet', $nino));
        $this->post(route('vacunas.dosis.store', $nino), ['dosis_id' => $this->esquema('PENTA', 1), 'fecha' => today()->subDays(70)->toDateString(), 'lote' => 'ab123']);

        $this->assertSame('AB123', Dosis::where('vacuna', 'PENTA')->value('lote'));
        $this->assertTrue(Dosis::where('vacuna', 'BCG')->value('externa'));

        $estados = $this->estados($nino);
        $this->assertSame(Carnet::APLICADA, $estados['BCG|1']);
        $this->assertSame(Carnet::APLICADA, $estados['PENTA|1']);
        $this->assertSame(Carnet::TOCA, $estados['PENTA|2']);       // 120 días: ya le toca
        $this->assertSame(Carnet::ATRASADA, $estados['ROTA|1']);    // 60 + 30 de gracia
        $this->assertSame(Carnet::PENDIENTE, $estados['SRP|1']);
        $this->assertSame(Carnet::A_DEMANDA, $estados['INFLA|1']);

        $this->get(route('vacunas.carnet', $nino))->assertOk()->assertSee('Del carnet físico')->assertSee('Atrasada');
        $this->get(route('vacunas.inicio'))->assertOk()->assertSee($nino->nombre_completo)->assertSee('Antirrotavirus');
    }

    public function test_reglas_al_registrar(): void
    {
        $nino = $this->nino(400);
        $servicio = app(Vacunacion::class);
        $registrar = fn (string $vacuna, int $dosis, CarbonInterface $fecha) => $servicio->registrar($nino, $this->personal, ['vacuna' => $vacuna, 'dosis' => $dosis, 'fecha' => $fecha->toDateString()]);

        $registrar('SRP', 1, today());
        $this->assertValidacion(fn () => $registrar('SRP', 1, today()));                 // repetida
        $this->assertValidacion(fn () => $registrar('PENTA', 1, today()->subDays(401))); // antes de nacer
        $this->assertValidacion(fn () => $registrar('PENTA', 1, today()->addDay()));     // futura
        $this->assertValidacion(fn () => $registrar('XYZ', 1, today()));                 // fuera del esquema

        // Las de a demanda se repiten.
        $registrar('INFLA', 1, today()->subYear());
        $registrar('INFLA', 1, today());
        $this->assertSame(2, Dosis::where('vacuna', 'INFLA')->count());
    }

    public function test_solo_el_centro_que_la_registro_anula_una_dosis(): void
    {
        $nino = $this->nino(100);
        $propia = app(Vacunacion::class)->registrar($nino, $this->personal, ['vacuna' => 'BCG', 'dosis' => 1, 'fecha' => today()->subDays(99)->toDateString()]);

        $otro = Centro::factory()->create();
        $ajena = Dosis::create(['centro_id' => $otro->id, 'paciente_id' => $nino->id, 'vacuna' => 'PENTA', 'dosis' => 1, 'fecha' => today()->subDays(30)]);

        $this->actingAs($this->enfermera);
        $this->delete(route('vacunas.dosis.destroy', $ajena))->assertForbidden();
        $this->delete(route('vacunas.dosis.destroy', $propia))->assertRedirect();

        $this->assertSoftDeleted($propia);
        $this->assertSame(Carnet::ATRASADA, $this->estados($nino)['BCG|1']);
    }

    public function test_acceso(): void
    {
        $nino = $this->nino(100);

        $this->actingAs($this->usuarioCon(Rol::Admision, $this->centro))->get(route('vacunas.carnet', $nino))->assertForbidden();
        $this->actingAs($this->usuarioCon(Rol::AdminCentro, $this->centro))->get(route('vacunas.inicio'))->assertForbidden();
        $this->get(route('vacunas.reporte'))->assertOk();
        $this->actingAs($this->usuarioCon(Rol::Enfermeria, $this->centro))->get(route('vacunas.inicio'))->assertForbidden(); // sin ficha de personal
    }

    public function test_reporte_de_dosis_aplicadas(): void
    {
        $servicio = app(Vacunacion::class);
        $bebe = $this->nino(70);
        $servicio->registrar($bebe, $this->personal, ['vacuna' => 'PENTA', 'dosis' => 1, 'fecha' => today()->toDateString()]);
        $servicio->registrar($bebe, $this->personal, ['vacuna' => 'BCG', 'dosis' => 1, 'fecha' => today()->toDateString(), 'externa' => true]);
        $anulada = $servicio->registrar($bebe, $this->personal, ['vacuna' => 'POLIO', 'dosis' => 1, 'fecha' => today()->toDateString()]);
        $servicio->anular($anulada);
        $adulta = Paciente::factory()->create(['centro_registro_id' => $this->centro->id, 'fecha_nacimiento' => today()->subYears(25)]);
        $servicio->registrar($adulta, $this->personal, ['vacuna' => 'DT', 'dosis' => 1, 'fecha' => today()->toDateString()]);

        $datos = app(ReporteVacunas::class)->dosis($this->centro->id, Periodo::entre(today()->startOfMonth()->toDateString(), today()->toDateString()));

        $this->assertSame(2, $datos['total']);
        $this->assertSame(['total' => 1, 'grupos' => ['0m' => 1]], $datos['dosis']['PENTA|1']);
        $this->assertSame(['total' => 1, 'grupos' => ['20' => 1]], $datos['dosis']['DT|1']);
        $this->assertArrayNotHasKey('BCG|1', $datos['dosis']);

        $this->actingAs($this->enfermera)->get(route('vacunas.reporte'))->assertOk()->assertSee('Pentavalente')->assertDontSee($bebe->nombres);
        $this->assertStringContainsString('Pentavalente', $this->get(route('vacunas.reporte', ['formato' => 'csv']))->streamedContent());
    }

    public function test_las_dosis_bajan_a_los_centros_del_mismo_municipio(): void
    {
        $vecino = Centro::factory()->create(['departamento' => Departamento::LaPaz, 'municipio' => 'El Alto']);
        $lejano = Centro::factory()->create(['departamento' => Departamento::LaPaz, 'municipio' => 'Viacha']);
        $nino = $this->nino(200);
        $otroNino = $this->nino(200);

        $delVecino = Dosis::create(['centro_id' => $vecino->id, 'paciente_id' => $nino->id, 'vacuna' => 'PENTA', 'dosis' => 1, 'fecha' => today()->subDays(100)]);
        $delLejano = Dosis::create(['centro_id' => $lejano->id, 'paciente_id' => $otroNino->id, 'vacuna' => 'PENTA', 'dosis' => 1, 'fecha' => today()->subDays(100)]);

        $cambios = collect(app(EmisorBajada::class)->cambios($this->centro, null)['cambios']);
        $ids = $cambios->where('entidad', 'vac_dosis')->pluck('id')->all();

        $this->assertContains($delVecino->id, $ids);
        $this->assertNotContains($delLejano->id, $ids);
        $this->assertContains($nino->id, $cambios->where('entidad', 'pacientes')->pluck('id')->all());
        // El id del personal es de cada servidor: no viaja.
        $this->assertArrayNotHasKey('personal_id', $cambios->firstWhere('id', $delVecino->id)['datos']);
    }

    public function test_recuerda_a_la_familia_una_vez_al_mes(): void
    {
        config(['salud.notificaciones' => ['simulado']]);
        $atrasado = $this->nino(200);
        $atrasado->update(['celular' => '71234567', 'acepta_avisos' => true]);
        $sinAviso = $this->nino(200);
        $sinAviso->update(['celular' => '71234567', 'acepta_avisos' => false]);
        $deOtroCentro = $this->nino(200);
        $deOtroCentro->update(['celular' => '71234567', 'acepta_avisos' => true, 'centro_registro_id' => Centro::factory()->create()->id]);
        $recienNacido = $this->nino(0);
        $recienNacido->update(['celular' => '71234567', 'acepta_avisos' => true]);
        app(Vacunacion::class)->registrar($recienNacido, $this->personal, ['vacuna' => 'BCG', 'dosis' => 1, 'fecha' => today()->toDateString()]);

        $this->artisan('salud:recordar-vacunas')->expectsOutputToContain('1 recordatorios')->assertSuccessful();
        $this->assertSame(0, app(RecordatorioVacunas::class)->encolar()); // ya avisado este mes

        $aviso = Notificacion::sole();
        $this->assertStringStartsWith("vacunas:{$atrasado->id}:", $aviso->clave);
        $this->assertStringNotContainsString($atrasado->nombres, $aviso->texto);
        $this->assertStringNotContainsString('PENTA', $aviso->texto);

        $this->assertSame(1, app(RecordatorioVacunas::class)->encolar(CarbonImmutable::today()->addMonth()));
    }

    public function test_importa_el_esquema(): void
    {
        $archivo = tempnam(sys_get_temp_dir(), 'pai');
        file_put_contents($archivo, "vacuna;nombre;protege;dosis;etiqueta;edad_dias;edad_maxima_dias;sexo\nBCG;BCG;Tuberculosis;1;Única;0;364;\nVPH;VPH;Papiloma;1;Única;3653;;F\n");

        $this->assertSame(2, app(ImportadorEsquema::class)->importar($archivo));
        $this->assertSame(['BCG', 'VPH'], EsquemaDosis::orderBy('orden')->pluck('vacuna')->all());

        // Con sexo: un niño no la ve en su carnet.
        $this->assertArrayNotHasKey('VPH|1', $this->estados($this->nino(4000)));

        file_put_contents($archivo, "vacuna;nombre;protege;dosis;etiqueta;edad_dias\nBCG;BCG;;uno;Única;0\n");
        $this->expectException(InvalidArgumentException::class);
        app(ImportadorEsquema::class)->importar($archivo);
    }

    private function nino(int $dias): Paciente
    {
        return Paciente::factory()->create([
            'centro_registro_id' => $this->centro->id, 'sexo' => Sexo::Masculino, 'fecha_nacimiento' => today()->subDays($dias),
        ]);
    }

    private function esquema(string $vacuna, int $dosis): int
    {
        return EsquemaDosis::where(['vacuna' => $vacuna, 'dosis' => $dosis])->value('id');
    }

    /** @return array<string, string> «VACUNA|dosis» => estado */
    private function estados(Paciente $paciente): array
    {
        $estados = [];
        foreach ((new Carnet)->de($paciente->fresh()) as $vacuna) {
            foreach ($vacuna['dosis'] as $d) {
                $estados[$vacuna['vacuna'].'|'.$d['esquema']->dosis] = $d['estado'];
            }
        }

        return $estados;
    }

    private function assertValidacion(callable $accion): void
    {
        try {
            $accion();
            $this->fail('Se esperaba un error de validación.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }
    }
}
