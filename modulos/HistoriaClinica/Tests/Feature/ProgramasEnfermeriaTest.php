<?php

namespace Modulos\HistoriaClinica\Tests\Feature;

use App\Enums\Profesion;
use App\Enums\Rol;
use App\Enums\Sexo;
use App\Models\Centro;
use App\Models\Paciente;
use App\Models\Personal;
use App\Models\User;
use App\Support\Periodo;
use App\Support\Salud;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Modulos\HistoriaClinica\database\seeders\Cie10Seeder;
use Modulos\HistoriaClinica\Enums\DesenlaceEmbarazo;
use Modulos\HistoriaClinica\Enums\EstadoConsulta;
use Modulos\HistoriaClinica\Enums\IndicadorOms;
use Modulos\HistoriaClinica\Enums\Medicion;
use Modulos\HistoriaClinica\Models\Consulta;
use Modulos\HistoriaClinica\Models\ControlCrecimiento;
use Modulos\HistoriaClinica\Models\Embarazo;
use Modulos\HistoriaClinica\Models\Preconsulta;
use Modulos\HistoriaClinica\Models\ReferenciaOms;
use Modulos\HistoriaClinica\Services\ControlesCrecimiento;
use Modulos\HistoriaClinica\Services\ControlesPrenatales;
use Modulos\HistoriaClinica\Services\ImportadorOms;
use Modulos\HistoriaClinica\Services\PuntajeZ;
use Modulos\HistoriaClinica\Services\RegistroConsultas;
use Modulos\HistoriaClinica\Services\ReportesClinicos;
use Tests\TestCase;

/**
 * Etapa 12: preconsulta de enfermería, control prenatal y control de crecimiento.
 *
 * Las tablas de la OMS de estas pruebas son inventadas (valores redondos para comprobar las
 * fórmulas): las reales se importan con salud:oms.
 */
class ProgramasEnfermeriaTest extends TestCase
{
    use RefreshDatabase;

    private Centro $centro;

    private User $enfermera;

    private Personal $personalEnfermeria;

    private User $medico;

    private Personal $personalMedico;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(Cie10Seeder::class);
        $this->centro = Centro::factory()->create(['codigo' => Salud::centro()]);

        $this->enfermera = $this->usuarioCon(Rol::Enfermeria, $this->centro);
        $this->personalEnfermeria = Personal::factory()->create([
            'centro_id' => $this->centro->id, 'user_id' => $this->enfermera->id, 'profesion' => Profesion::Enfermeria,
        ]);
        $this->medico = $this->usuarioCon(Rol::Medico, $this->centro);
        $this->personalMedico = Personal::factory()->create(['centro_id' => $this->centro->id, 'user_id' => $this->medico->id]);
    }

    public function test_los_signos_de_la_preconsulta_pasan_a_la_consulta_del_medico(): void
    {
        $paciente = $this->paciente();

        $this->actingAs($this->enfermera)
            ->post(route('historia.preconsultas.store', $paciente), [
                'presion_sistolica' => 130, 'presion_diastolica' => 85, 'temperatura' => '37.8', 'peso' => '70', 'talla' => '165',
                'nota' => 'Dolor de cabeza desde ayer',
            ])
            ->assertRedirect(route('historia.inicio'));

        $preconsulta = Preconsulta::sole();
        $this->assertStringNotContainsString('cabeza', DB::table('hcl_preconsultas')->value('nota'));

        $this->actingAs($this->medico)->post(route('historia.consultas.store', $paciente))->assertRedirect();
        $consulta = Consulta::sole();

        $this->assertSame(130, $consulta->presion_sistolica);
        $this->assertSame('37.8', (string) $consulta->temperatura);
        $this->assertSame($consulta->id, $preconsulta->fresh()->consulta_id);

        $this->get(route('historia.consultas.edit', $consulta))
            ->assertOk()->assertSee('Preconsulta de enfermería')->assertSee('Dolor de cabeza desde ayer');

        // Abrir la misma consulta otra vez no vuelve a copiar nada.
        $consulta->update(['presion_sistolica' => 120]);
        $this->post(route('historia.consultas.store', $paciente));
        $this->assertSame(120, $consulta->fresh()->presion_sistolica);
    }

    public function test_la_atencion_del_consultorio_tambien_toma_la_preconsulta(): void
    {
        $paciente = $this->paciente();
        $this->actingAs($this->enfermera)->post(route('historia.preconsultas.store', $paciente), ['frecuencia_cardiaca' => 88]);

        $consulta = app(RegistroConsultas::class)->registrarAtencion(
            (string) str()->uuid(), $paciente->id, $this->personalMedico->id, $this->centro->id, null);

        $this->assertSame(88, $consulta->fresh()->frecuencia_cardiaca);
        $this->assertSame($consulta->id, Preconsulta::sole()->consulta_id);
    }

    public function test_la_preconsulta_de_ayer_no_pasa_y_hace_falta_al_menos_un_signo(): void
    {
        $paciente = $this->paciente();

        $this->actingAs($this->enfermera)
            ->post(route('historia.preconsultas.store', $paciente), ['nota' => 'Solo una nota'])
            ->assertSessionHasErrors('presion_sistolica');

        $this->post(route('historia.preconsultas.store', $paciente), ['saturacion' => 93]);
        Preconsulta::query()->update(['tomada_en' => now()->subDay()]);

        $this->actingAs($this->medico)->post(route('historia.consultas.store', $paciente));
        $this->assertNull(Consulta::sole()->saturacion);
        $this->assertNull(Preconsulta::sole()->consulta_id);
    }

    public function test_enfermeria_no_lee_ni_escribe_consultas(): void
    {
        $paciente = $this->paciente();
        $consulta = Consulta::create([
            'centro_id' => $this->centro->id, 'paciente_id' => $paciente->id, 'personal_id' => $this->personalMedico->id,
            'atendida_en' => now(), 'primera_vez' => true, 'estado' => EstadoConsulta::Cerrada, 'cerrada_en' => now(),
            'motivo' => 'Motivo reservado al médico',
        ]);

        $this->actingAs($this->enfermera);
        $this->post(route('historia.consultas.store', $paciente))->assertForbidden();
        $this->get(route('historia.consultas.show', $consulta))->assertForbidden();
        $this->get(route('historia.consultas.receta', $consulta))->assertForbidden();
        $this->get(route('historia.paciente', $paciente))
            ->assertOk()->assertDontSee('Motivo reservado al médico')->assertDontSee('Nueva consulta')->assertSee('Preconsulta');
        $this->get(route('historia.inicio'))->assertOk()->assertDontSee('Consultas sin cerrar');

        // Enfermería sin ficha de personal activa en el centro no entra.
        $this->personalEnfermeria->update(['activo' => false]);
        $this->actingAs($this->enfermera->fresh())->get(route('historia.inicio'))->assertForbidden();

        // La ventanilla tampoco.
        $this->actingAs($this->usuarioCon(Rol::Admision, $this->centro))
            ->get(route('historia.preconsultas.create', $paciente))->assertForbidden();
    }

    public function test_captacion_calcula_la_fpp_y_la_edad_gestacional_de_cada_control(): void
    {
        $madre = $this->paciente(Sexo::Femenino);
        $fum = today()->subDays(100);

        $this->actingAs($this->enfermera)
            ->post(route('historia.embarazos.store', $madre), [
                'fum' => $fum->toDateString(), 'gestas' => 2, 'partos' => 1, 'cesareas' => 0, 'abortos' => 0, 'riesgo' => 'bajo',
            ])
            ->assertRedirect();

        $embarazo = Embarazo::sole();
        $this->assertSame($fum->copy()->addDays(280)->toDateString(), $embarazo->fpp->toDateString());

        $this->post(route('historia.embarazos.control', $embarazo), ['fecha' => today()->subDays(30)->toDateString(), 'peso' => '58.5', 'hierro' => '1'])
            ->assertRedirect(route('historia.embarazos.show', $embarazo));
        $this->post(route('historia.embarazos.control', $embarazo), ['fecha' => today()->toDateString(), 'presion_sistolica' => 110, 'presion_diastolica' => 70]);

        $controles = $embarazo->controles()->get();
        $this->assertSame([1, 2], $controles->pluck('numero')->all());
        $this->assertSame([70, 100], $controles->pluck('edad_gestacional')->all());
        $this->assertSame('14 s 2 d', Embarazo::semanas(100));

        $this->get(route('historia.embarazos.show', $embarazo))->assertOk()->assertSee('14 s 2 d');

        // Sin FUM, se cuenta desde la FPP.
        $sinFum = new Embarazo(['fpp' => today()->addDays(180)]);
        $this->assertSame(100, $sinFum->edadGestacional(today()));
    }

    public function test_reglas_del_control_prenatal(): void
    {
        $servicio = app(ControlesPrenatales::class);
        $madre = $this->paciente(Sexo::Femenino);

        $this->assertValidacion(fn () => $servicio->captar($this->paciente(Sexo::Masculino), $this->personalEnfermeria, ['fum' => today()->subDays(60)]));
        $this->assertValidacion(fn () => $servicio->captar($madre, $this->personalEnfermeria, []));

        $embarazo = $servicio->captar($madre, $this->personalEnfermeria, ['fum' => today()->subDays(60)->toDateString()]);
        $this->assertValidacion(fn () => $servicio->captar($madre, $this->personalEnfermeria, ['fum' => today()->subDays(10)->toDateString()]));

        // Control antes de la FUM: la fecha está mal.
        $this->assertValidacion(fn () => $servicio->registrarControl($embarazo, $this->personalEnfermeria, ['fecha' => today()->subDays(61)->toDateString()]));

        $servicio->cerrar($embarazo, DesenlaceEmbarazo::Aborto, CarbonImmutable::today());
        $this->assertValidacion(fn () => $servicio->registrarControl($embarazo->fresh(), $this->personalEnfermeria, ['fecha' => today()->toDateString()]));

        // Cerrado el anterior, puede captarse uno nuevo.
        $this->assertTrue($servicio->captar($madre, $this->personalEnfermeria, ['fum' => today()->subDays(5)->toDateString()])->enCurso());

        // Un embarazo de otro centro no se abre.
        $otro = Centro::factory()->create();
        $ajeno = Embarazo::create(['centro_id' => $otro->id, 'paciente_id' => $this->paciente(Sexo::Femenino)->id,
            'personal_id' => Personal::factory()->create(['centro_id' => $otro->id])->id, 'fpp' => today()->addMonths(3), 'estado' => Embarazo::EN_CURSO]);
        $this->actingAs($this->enfermera)->get(route('historia.embarazos.show', $ajeno))->assertForbidden();
    }

    public function test_puntaje_z_con_el_metodo_lms(): void
    {
        // L = 1: la curva es normal; Z = (X/M − 1)/S.
        $this->assertEqualsWithDelta(1.0, PuntajeZ::lms(11, 1, 10, 0.1, false), 1e-9);
        // L = 0: logaritmo.
        $this->assertEqualsWithDelta(log(1.1) / 0.1, PuntajeZ::lms(11, 0, 10, 0.1, false), 1e-9);
        // La inversa devuelve el valor.
        $this->assertEqualsWithDelta(11.0, PuntajeZ::valor(PuntajeZ::lms(11, -0.4, 10, 0.12, false), -0.4, 10, 0.12), 1e-9);

        // Más allá de +3 en peso: se mide en unidades de la distancia entre 2 y 3 DE.
        [$l, $m, $s] = [-0.5, 10, 0.12];
        $de3 = PuntajeZ::valor(3, $l, $m, $s);
        $de2 = PuntajeZ::valor(2, $l, $m, $s);
        $valor = $de3 + ($de3 - $de2);
        $this->assertEqualsWithDelta(4.0, PuntajeZ::lms($valor, $l, $m, $s, true), 1e-9);
        $this->assertNotEqualsWithDelta(4.0, PuntajeZ::lms($valor, $l, $m, $s, false), 0.01);

        $this->assertSame(['Desnutrición aguda moderada', 'alerta'], PuntajeZ::clasificar(IndicadorOms::PesoLongitud, -2.5));
        $this->assertSame(['Talla baja severa', 'grave'], PuntajeZ::clasificar(IndicadorOms::TallaEdad, -3.2));
        $this->assertSame(['Sin referencia', 'normal'], PuntajeZ::clasificar(IndicadorOms::PesoEdad, null));
    }

    public function test_control_de_crecimiento_con_puntajes_y_correccion_de_la_talla(): void
    {
        $nino = $this->paciente(Sexo::Masculino, today()->subDays(500));
        $fecha = today();

        // Tablas inventadas: solo las filas que va a buscar.
        foreach ([['peso_edad', 500, 10.0], ['talla_edad', 500, 80.0], ['peso_longitud', 75.7, 9.0]] as [$indicador, $x, $m]) {
            ReferenciaOms::create(['indicador' => $indicador, 'sexo' => 'M', 'x' => $x, 'l' => 1, 'm' => $m, 's' => 0.1]);
        }

        $this->actingAs($this->enfermera)
            ->post(route('historia.crecimiento.store', $nino), [
                'fecha' => $fecha->toDateString(), 'peso' => '8', 'talla' => '75', 'medicion' => Medicion::DePie->value,
            ])
            ->assertRedirect(route('historia.crecimiento', $nino));

        $control = ControlCrecimiento::sole();
        $this->assertSame(500, $control->edad_dias);
        $this->assertSame(-2.0, $control->z_peso_edad);
        // Menor de 2 años medido de pie: se suman 0,7 cm (75,7) para comparar con la longitud.
        $this->assertSame(-0.54, $control->z_talla_edad);
        $this->assertSame(-1.11, $control->z_peso_talla);

        $this->get(route('historia.crecimiento', $nino))->assertOk()->assertSee('Normal')->assertSee('-2,00');

        // Sin fila de referencia no hay puntaje, pero el control se guarda.
        $sin = app(ControlesCrecimiento::class)->puntajes($nino, 600, 9, 78, Medicion::Acostado);
        $this->assertSame(['z_peso_edad' => null, 'z_talla_edad' => null, 'z_peso_talla' => null], $sin);

        // Mayor de 5 años: no.
        $grande = $this->paciente(Sexo::Femenino, today()->subYears(6));
        $this->post(route('historia.crecimiento.store', $grande), ['fecha' => $fecha->toDateString(), 'peso' => '20', 'talla' => '115', 'medicion' => 'de_pie'])
            ->assertSessionHasErrors('fecha');
    }

    public function test_importa_las_tablas_de_la_oms(): void
    {
        $importador = app(ImportadorOms::class);

        $propio = tempnam(sys_get_temp_dir(), 'oms');
        file_put_contents($propio, "indicador;sexo;x;l;m;s\npeso_edad;F;0;0,3809;3,2322;0,14171\npeso_edad;F;1;0,3259;3,2149;0,13916\n");
        $this->assertSame(2, $importador->importar($propio));

        // Tabla expandida de la OMS (tabuladores, «Day»), con indicador y sexo indicados.
        $oms = tempnam(sys_get_temp_dir(), 'oms');
        file_put_contents($oms, "Day\tL\tM\tS\tSD3neg\n0\t1\t49.8842\t0.03795\t44.2\n1\t1\t50.0601\t0.03785\t44.4\n");
        $this->assertSame(2, $importador->importar($oms, IndicadorOms::TallaEdad, Sexo::Masculino));

        // Volver a importar reemplaza, no duplica.
        $importador->importar($propio);
        $this->assertSame(4, ReferenciaOms::count());
        $this->assertEqualsWithDelta(3.2149, ReferenciaOms::where(['indicador' => 'peso_edad', 'sexo' => 'F', 'x' => 1])->value('m'), 1e-6);

        $this->expectException(InvalidArgumentException::class);
        $importador->importar($oms);

        @unlink($propio);
        @unlink($oms);
    }

    public function test_reporte_de_programas(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-20 10:00'));
        $prenatal = app(ControlesPrenatales::class);
        $crecimiento = app(ControlesCrecimiento::class);

        // Precoz (10 semanas en noviembre) y con 4.º control en noviembre.
        $madre = $this->paciente(Sexo::Femenino, today()->subYears(17));
        $embarazo = $prenatal->captar($madre, $this->personalEnfermeria, ['fum' => '2026-09-01', 'riesgo' => 'alto']);
        $prenatal->registrarControl($embarazo, $this->personalEnfermeria, ['fecha' => '2026-11-10', 'hierro' => true]);

        $otra = $this->paciente(Sexo::Femenino, today()->subYears(30));
        $tardio = $prenatal->captar($otra, $this->personalEnfermeria, ['fum' => '2026-04-01']);
        foreach (['2026-09-10', '2026-10-01', '2026-10-20', '2026-11-05'] as $fecha) {
            $prenatal->registrarControl($tardio, $this->personalEnfermeria, ['fecha' => $fecha]);
        }

        // Niño: primer control del año en octubre (fuera del periodo), repetido en noviembre.
        $nino = $this->paciente(Sexo::Masculino, today()->subDays(200));
        $crecimiento->registrar($nino, $this->personalEnfermeria, ['fecha' => '2026-10-15', 'peso' => 7, 'talla' => 65, 'medicion' => 'acostado']);
        $crecimiento->registrar($nino, $this->personalEnfermeria, ['fecha' => '2026-11-15', 'peso' => 7.5, 'talla' => 66, 'medicion' => 'acostado']);
        $nina = $this->paciente(Sexo::Femenino, today()->subDays(900));
        $control = $crecimiento->registrar($nina, $this->personalEnfermeria, ['fecha' => '2026-11-18', 'peso' => 10, 'talla' => 85, 'medicion' => 'de_pie']);
        $control->update(['z_peso_talla' => -2.4, 'z_talla_edad' => -2.1]);

        $datos = app(ReportesClinicos::class)->programas($this->centro->id, Periodo::entre('2026-11-01', '2026-11-30'));

        $this->assertSame([
            'controles' => 2, 'nuevas' => 1, 'nuevas_precoz' => 1, 'cuarto_control' => 1, 'con_hierro' => 1, 'alto_riesgo' => 1,
            'nuevas_por_edad' => ['15' => 1],
        ], $datos['prenatal']);
        $this->assertSame(2, $datos['crecimiento']['controles']);
        $this->assertEquals(['menor_1' => ['repetidos' => 1], 'de_2_a_4' => ['nuevos' => 1]], $datos['crecimiento']['por_edad']);
        $this->assertEquals(['sin_referencia' => 1, 'desnutricion_moderada' => 1], $datos['crecimiento']['peso_talla']);
        $this->assertSame(1, $datos['crecimiento']['talla_baja']);

        $this->actingAs($this->enfermera)
            ->get(route('historia.reportes.programas', ['desde' => '2026-11-01', 'hasta' => '2026-11-30']))
            ->assertOk()->assertSee('Embarazadas con 4.º control')->assertDontSee($madre->nombres);
        $csv = $this->get(route('historia.reportes.programas', ['desde' => '2026-11-01', 'hasta' => '2026-11-30', 'formato' => 'csv']));
        $csv->assertOk();
        $this->assertStringContainsString('"Desnutrición aguda moderada";1', $csv->streamedContent());
    }

    private function paciente(Sexo $sexo = Sexo::Femenino, ?CarbonInterface $nacimiento = null): Paciente
    {
        return Paciente::factory()->create([
            'centro_registro_id' => $this->centro->id,
            'sexo' => $sexo,
            'fecha_nacimiento' => $nacimiento ?? today()->subYears(30),
        ]);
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
