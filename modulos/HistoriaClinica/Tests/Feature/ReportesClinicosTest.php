<?php

namespace Modulos\HistoriaClinica\Tests\Feature;

use App\Enums\GrupoEtario;
use App\Enums\Rol;
use App\Models\Centro;
use App\Models\Paciente;
use App\Models\Personal;
use App\Models\User;
use App\Support\Periodo;
use App\Support\Salud;
use App\Support\SemanaEpidemiologica;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modulos\HistoriaClinica\database\seeders\Cie10Seeder;
use Modulos\HistoriaClinica\Enums\EstadoConsulta;
use Modulos\HistoriaClinica\Enums\TipoDiagnostico;
use Modulos\HistoriaClinica\Models\Consulta;
use Modulos\HistoriaClinica\Services\ReportesClinicos;
use Tests\TestCase;

/**
 * Etapa 10: reportes de consulta externa para el SNIS. Solo consultas cerradas del centro,
 * por grupo de edad y sexo; solo cifras; los ven sus profesionales y su administrador.
 */
class ReportesClinicosTest extends TestCase
{
    use RefreshDatabase;

    private Centro $centro;

    private User $medico;

    private Personal $profesional;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(Cie10Seeder::class);
        $this->centro = Centro::factory()->create(['codigo' => Salud::centro()]);
        $this->medico = $this->usuarioCon(Rol::Medico, $this->centro);
        $this->profesional = Personal::factory()->create(['centro_id' => $this->centro->id, 'user_id' => $this->medico->id, 'nombres' => 'Ana', 'apellidos' => 'Rojas']);
    }

    public function test_produccion_cuenta_nuevas_y_repetidas_por_edad_y_sexo(): void
    {
        $nina = $this->paciente('F', '2023-05-01');
        $hombre = $this->paciente('M', '1990-03-15');

        $this->consulta($nina, '2026-11-03', ['J00'], primeraVez: true);
        $this->consulta($nina, '2026-11-20', ['J00']);
        $this->consulta($hombre, '2026-11-10', ['I10'], primeraVez: true);
        // No cuentan: borrador, descartada, fuera del periodo y de otro centro.
        $this->consulta($hombre, '2026-11-11', ['I10'], estado: EstadoConsulta::Borrador);
        $descartada = $this->consulta($hombre, '2026-11-12', ['I10']);
        DB::table('hcl_consultas')->where('id', $descartada->id)->update(['deleted_at' => now()]);
        $this->consulta($hombre, '2026-10-31', ['I10']);
        $this->consulta($hombre, '2026-11-13', ['I10'], centro: Centro::factory()->create());

        $datos = app(ReportesClinicos::class)->produccion($this->centro->id, $this->periodo('2026-11-01', '2026-11-30'));

        $this->assertSame(['nuevas' => 2, 'repetidas' => 1, 'total' => 3], $datos['totales']);
        $this->assertSame(['F' => 1, 'M' => 0], $datos['nuevas'][GrupoEtario::De1A4->value]);
        $this->assertSame(['F' => 1, 'M' => 0], $datos['repetidas'][GrupoEtario::De1A4->value]);
        $this->assertSame(['F' => 0, 'M' => 1], $datos['nuevas'][GrupoEtario::De20A39->value]);
        $this->assertSame([['nombre' => 'Ana Rojas', 'nuevas' => 2, 'repetidas' => 1]], $datos['profesionales']);

        $this->actingAs($this->medico)->get(route('historia.reportes.produccion', ['desde' => '2026-11-01', 'hasta' => '2026-11-30']))
            ->assertOk()->assertSee('Ana Rojas')->assertDontSee($nina->nombres);
    }

    public function test_morbilidad_ordena_por_frecuencia_y_puede_incluir_secundarios(): void
    {
        $paciente = $this->paciente('F', '1980-01-01');
        $this->consulta($paciente, '2026-11-03', ['J02.9', 'R50.9']);
        $this->consulta($paciente, '2026-11-04', ['J02.9']);
        $this->consulta($paciente, '2026-11-05', ['N39.0']);

        $reportes = app(ReportesClinicos::class);
        $periodo = $this->periodo('2026-11-01', '2026-11-30');

        $principales = $reportes->morbilidad($this->centro->id, $periodo);
        $this->assertSame(['J02.9' => 2, 'N39.0' => 1], array_column($principales, 'total', 'codigo'));
        $this->assertSame(2, $principales[0]['F']);
        $this->assertSame(2, $principales[0]['matriz'][GrupoEtario::De40A49->value]['F']);

        $todos = $reportes->morbilidad($this->centro->id, $periodo, todos: true);
        $this->assertSame(['J02.9' => 2, 'N39.0' => 1, 'R50.9' => 1], array_column($todos, 'total', 'codigo'));

        $this->actingAs($this->medico)->get(route('historia.reportes.morbilidad', ['desde' => '2026-11-01', 'hasta' => '2026-11-30']))
            ->assertOk()->assertSee('J02.9')->assertDontSee('R50.9');
    }

    public function test_vigilancia_semanal_agrupa_por_evento_y_cuenta_cada_consulta_una_vez(): void
    {
        $nino = $this->paciente('M', '2020-01-01');
        $semana = SemanaEpidemiologica::de(2026, 48); // domingo 29/11 al sábado 05/12

        $this->consulta($nino, '2026-11-29', ['A09', 'A06.0']); // dos códigos de EDA: un caso
        $this->consulta($nino, '2026-12-05', ['J06.9']);
        $this->consulta($nino, '2026-12-02', ['J18.9'], tipo: TipoDiagnostico::Presuntivo);
        $this->consulta($nino, '2026-12-06', ['A09']); // ya es la semana 49

        $eventos = collect(app(ReportesClinicos::class)->vigilancia($this->centro->id, $semana))->keyBy('evento');

        $this->assertSame(1, $eventos['Enfermedad diarreica aguda (EDA)']['total']);
        $this->assertSame(1, $eventos['Enfermedad diarreica aguda (EDA)']['matriz'][GrupoEtario::De5A9->value]['M']);
        $this->assertSame(1, $eventos['Infección respiratoria aguda (IRA) sin neumonía']['total']);
        $this->assertSame(1, $eventos['Neumonía']['total']);
        $this->assertSame(0, $eventos['Dengue']['total']);

        $this->assertTrue(ReportesClinicos::coincide('A09', ['A00-A09']));
        $this->assertTrue(ReportesClinicos::coincide('B57.1', ['B57']));
        $this->assertTrue(ReportesClinicos::coincide('U07.1', ['U07.1']));
        $this->assertFalse(ReportesClinicos::coincide('U07.2', ['U07.1']));
        $this->assertFalse(ReportesClinicos::coincide('J18.9', ['J00-J06', 'J20-J22']));

        $this->actingAs($this->medico)->get(route('historia.reportes.vigilancia', ['semana' => '2026-48']))
            ->assertOk()->assertSee('Semana 48 de 2026');
    }

    public function test_csv_para_excel_sin_datos_de_pacientes(): void
    {
        $paciente = $this->paciente('F', '1980-01-01');
        $this->consulta($paciente, now()->toDateString(), ['J00'], primeraVez: true);

        $respuesta = $this->actingAs($this->medico)->get(route('historia.reportes.morbilidad', ['formato' => 'csv']));
        $respuesta->assertOk()->assertHeader('content-type', 'text/csv; charset=utf-8');
        $csv = $respuesta->streamedContent();

        $this->assertStringStartsWith("\u{FEFF}CIE-10;Diagnóstico;", $csv);
        $this->assertStringContainsString('J00;', $csv);
        $this->assertStringNotContainsString($paciente->nombres, $csv);
        $this->assertStringNotContainsString($paciente->ci, $csv);

        foreach (['produccion', 'vigilancia'] as $reporte) {
            $this->get(route("historia.reportes.{$reporte}", ['formato' => 'csv']))->assertOk()->assertDownload();
        }
    }

    public function test_acceso_profesionales_y_administrador_del_centro(): void
    {
        $this->actingAs($this->usuarioCon(Rol::AdminCentro, $this->centro))
            ->get(route('historia.reportes.produccion'))->assertOk();
        $this->get(route('reportes.index'))->assertOk()->assertSee('Morbilidad (CIE-10)');
        $this->get(route('historia.inicio'))->assertForbidden(); // los reportes sí, la historia no

        $this->actingAs($this->usuarioCon(Rol::Admision, $this->centro))
            ->get(route('historia.reportes.morbilidad'))->assertForbidden();
        $this->get(route('reportes.index'))->assertForbidden();

        $this->actingAs($this->medico)->get(route('historia.reportes.morbilidad', ['desde' => '2025-01-01', 'hasta' => '2026-12-01']))->assertStatus(422);
    }

    private function paciente(string $sexo, string $nacimiento): Paciente
    {
        return Paciente::factory()->create(['centro_registro_id' => $this->centro->id, 'sexo' => $sexo, 'fecha_nacimiento' => $nacimiento]);
    }

    /**
     * @param  list<string>  $codigos  El primero es el principal.
     */
    private function consulta(Paciente $paciente, string $fecha, array $codigos, bool $primeraVez = false, EstadoConsulta $estado = EstadoConsulta::Cerrada, ?Centro $centro = null, TipoDiagnostico $tipo = TipoDiagnostico::Definitivo): Consulta
    {
        $consulta = Consulta::create([
            'centro_id' => ($centro ?? $this->centro)->id,
            'paciente_id' => $paciente->id,
            'personal_id' => $this->profesional->id,
            'atendida_en' => CarbonImmutable::parse($fecha)->setTime(10, 0),
            'primera_vez' => $primeraVez,
            'estado' => $estado,
            'cerrada_en' => $estado === EstadoConsulta::Cerrada ? CarbonImmutable::parse($fecha)->setTime(10, 15) : null,
            'motivo' => 'Control',
        ]);

        foreach ($codigos as $i => $codigo) {
            $consulta->diagnosticos()->create(['cie10_codigo' => $codigo, 'tipo' => $tipo, 'principal' => $i === 0, 'orden' => $i + 1]);
        }

        return $consulta;
    }

    private function periodo(string $desde, string $hasta): Periodo
    {
        return Periodo::entre($desde, $hasta);
    }
}
