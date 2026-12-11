<?php

namespace Modulos\HistoriaClinica\Tests\Feature;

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
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Modulos\HistoriaClinica\database\seeders\SuplementosSeeder;
use Modulos\HistoriaClinica\Enums\DesenlaceEmbarazo;
use Modulos\HistoriaClinica\Models\ControlCrecimiento;
use Modulos\HistoriaClinica\Models\Embarazo;
use Modulos\HistoriaClinica\Models\EsquemaSuplemento;
use Modulos\HistoriaClinica\Models\Parto;
use Modulos\HistoriaClinica\Services\ControlesCrecimiento;
use Modulos\HistoriaClinica\Services\ControlesPrenatales;
use Modulos\HistoriaClinica\Services\ImportadorSuplementos;
use Modulos\HistoriaClinica\Services\Partos;
use Modulos\HistoriaClinica\Services\RecordatorioControles;
use Modulos\HistoriaClinica\Services\ReportesClinicos;
use Modulos\HistoriaClinica\Services\Seguimiento;
use Modulos\HistoriaClinica\Services\Suplementos;
use Tests\TestCase;

/**
 * Etapa 15: carnet perinatal (exámenes), parto y recién nacido, puerperio, suplementos del
 * menor de 5 años, próximo control, seguimiento y aviso del día antes.
 * Fecha fija: martes 9 de marzo de 2027.
 */
class MaternoInfantilTest extends TestCase
{
    use RefreshDatabase;

    private Centro $centro;

    private User $enfermera;

    private Personal $personal;

    private Paciente $madre;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2027-03-09 10:00'));
        $this->seed(SuplementosSeeder::class);
        $this->centro = Centro::factory()->create(['codigo' => Salud::centro()]);
        $this->enfermera = $this->usuarioCon(Rol::Enfermeria, $this->centro);
        $this->personal = Personal::factory()->create([
            'centro_id' => $this->centro->id, 'user_id' => $this->enfermera->id, 'profesion' => Profesion::Enfermeria,
        ]);
        $this->madre = Paciente::factory()->create([
            'sexo' => Sexo::Femenino, 'fecha_nacimiento' => '2000-05-10', 'apellido_paterno' => 'Quispe', 'apellido_materno' => 'Mamani',
            'celular' => '71234567', 'acepta_avisos' => true, 'centro_registro_id' => $this->centro->id,
        ]);
    }

    /** Embarazo captado con FUM hace las semanas indicadas. */
    private function embarazo(int $semanas = 20): Embarazo
    {
        return app(ControlesPrenatales::class)->captar($this->madre, $this->personal, [
            'fum' => today()->subWeeks($semanas)->toDateString(), 'gestas' => 2, 'partos' => 1, 'cesareas' => 0, 'abortos' => 0,
            'riesgo' => 'bajo', 'peso_previo' => 55, 'talla_madre' => 152, 'planeado' => true,
        ]);
    }

    private function parto(Embarazo $embarazo, array $datos = []): Parto
    {
        return app(Partos::class)->registrar($embarazo, $this->personal, [
            'fecha_hora' => now()->subHours(3)->toDateTimeString(), 'tipo' => 'vaginal', 'lugar' => 'este_centro', 'atendido_por' => 'enfermeria',
            'recien_nacidos' => [['sexo' => 'M', 'vivo' => true, 'peso_gramos' => 3100, 'talla' => 49, 'apgar_1' => 8, 'apgar_5' => 9]],
            ...$datos,
        ]);
    }

    public function test_captacion_con_datos_del_clap_y_proximo_control_sugerido(): void
    {
        $embarazo = $this->embarazo(20);
        $this->assertSame('55.00', $embarazo->peso_previo);
        $this->assertTrue($embarazo->planeado);

        $prenatal = app(ControlesPrenatales::class);
        // 20 semanas: el siguiente en 4 semanas; 30 semanas: en 2; 37: en 1 (sin pasar la FPP).
        $this->assertSame('2027-04-06', $prenatal->registrarControl($embarazo, $this->personal, ['fecha' => today()->toDateString()])->proximo_control->toDateString());
        $this->travel(10)->weeks();
        $this->assertSame(today()->addWeeks(2)->toDateString(), $prenatal->registrarControl($embarazo, $this->personal, ['fecha' => today()->toDateString()])->proximo_control->toDateString());
        $this->assertSame('2027-06-01', $prenatal->registrarControl($embarazo, $this->personal, ['fecha' => today()->toDateString(), 'proximo_control' => '2027-06-01'])->proximo_control->toDateString());

        // Desde la pantalla: la fecha sugerida viene en el formulario.
        $this->actingAs($this->enfermera)->get(route('historia.embarazos.show', $embarazo))->assertOk()
            ->assertSee('Próximo control')->assertSee(today()->addWeeks(2)->toDateString())
            ->assertSee('Registrar el parto')->assertSee('Cerrar sin parto');
    }

    public function test_examenes_cifrados_y_en_el_reporte(): void
    {
        $embarazo = $this->embarazo();

        $this->actingAs($this->enfermera)->post(route('historia.embarazos.examen', $embarazo), [
            'tipo' => 'sifilis', 'fecha' => today()->toDateString(), 'resultado' => 'Reactivo', 'alterado' => '1',
        ])->assertSessionHasNoErrors();
        $this->post(route('historia.embarazos.examen', $embarazo), ['tipo' => 'vih', 'fecha' => today()->toDateString(), 'resultado' => 'No reactivo']);
        $this->post(route('historia.embarazos.examen', $embarazo), ['tipo' => 'radiografia', 'fecha' => today()->toDateString(), 'resultado' => 'x'])->assertSessionHasErrors('tipo');

        $this->assertStringNotContainsString('Reactivo', (string) DB::table('hcl_examenes_prenatales')->where('tipo', 'sifilis')->value('resultado'));
        $this->get(route('historia.embarazos.show', $embarazo))->assertSee('Prueba rápida de sífilis')->assertSee('Reactivo (alterado)');

        $cifras = app(ReportesClinicos::class)->programas($this->centro->id, Periodo::entre('2027-03-01', '2027-03-31'));
        $this->assertSame(['realizados' => 1, 'alterados' => 1], $cifras['examenes']['sifilis']);
        $this->assertSame(['realizados' => 1, 'alterados' => 0], $cifras['examenes']['vih']);
    }

    public function test_el_parto_cierra_el_embarazo_y_registra_al_recien_nacido(): void
    {
        $embarazo = $this->embarazo(39);

        $this->actingAs($this->enfermera)->post(route('historia.embarazos.parto', $embarazo), [
            'fecha_hora' => now()->subHours(2)->format('Y-m-d\TH:i'), 'tipo' => 'vaginal', 'lugar' => 'este_centro', 'atendido_por' => 'enfermeria',
            'recien_nacidos' => [
                ['sexo' => 'F', 'vivo' => '1', 'peso_gramos' => 2400, 'talla' => 46.5, 'perimetro_cefalico' => 32, 'apgar_1' => 7, 'apgar_5' => 9],
                ['sexo' => '', 'vivo' => '1'], // fila vacía del gemelar: no se envía
            ],
        ])->assertSessionHasNoErrors()->assertRedirect(route('historia.embarazos.show', $embarazo));

        $embarazo->refresh();
        $this->assertFalse($embarazo->enCurso());
        $this->assertSame(DesenlaceEmbarazo::Parto, $embarazo->desenlace);
        $this->assertSame(today()->toDateString(), $embarazo->terminado_en->toDateString());

        $parto = $embarazo->parto()->with('recienNacidos.paciente')->sole();
        $this->assertSame(273, $parto->edad_gestacional);
        $rn = $parto->recienNacidos->sole();
        $this->assertTrue($rn->bajoPeso());

        // Paciente nuevo con código temporal y los datos de contacto de la madre.
        $bebe = $rn->paciente;
        $this->assertTrue($bebe->sin_documento);
        $this->assertNotNull($bebe->codigo_temporal);
        $this->assertSame(['Recién nacido', 'Quispe', 'Mamani'], [$bebe->nombres, $bebe->apellido_paterno, $bebe->apellido_materno]);
        $this->assertSame([Sexo::Femenino, today()->toDateString(), '71234567', true, $this->centro->id],
            [$bebe->sexo, $bebe->fecha_nacimiento->toDateString(), $bebe->celular, $bebe->acepta_avisos, $bebe->centro_registro_id]);

        // Su primer control de crecimiento, al nacer.
        $control = ControlCrecimiento::where('paciente_id', $bebe->id)->sole();
        $this->assertSame([0, '2.40', '46.5'], [$control->edad_dias, $control->peso, $control->talla]);
        $this->assertSame(today()->addDays(30)->toDateString(), $control->proximo_control->toDateString());

        $this->get(route('historia.embarazos.show', $embarazo))->assertOk()->assertSee('Nacido vivo')->assertSee($bebe->codigo_temporal)
            ->assertDontSee('Registrar el parto')->assertSee('Nuevo control de puerperio');

        // No se registra dos veces.
        $this->expectException(ValidationException::class);
        $this->parto($embarazo);
    }

    public function test_gemelos_nacido_muerto_y_fechas_imposibles(): void
    {
        $embarazo = $this->embarazo(36);

        try {
            $this->parto($embarazo, ['fecha_hora' => today()->subWeeks(30)->toDateTimeString()]);
            $this->fail('Un parto a las 6 semanas no es posible.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('fecha_hora', $e->errors());
        }

        $parto = $this->parto($embarazo, ['tipo' => 'cesarea', 'recien_nacidos' => [
            ['sexo' => 'M', 'vivo' => true, 'peso_gramos' => 2300],
            ['sexo' => 'F', 'vivo' => false, 'peso_gramos' => 1900],
        ]]);

        $this->assertSame(DesenlaceEmbarazo::Cesarea, $embarazo->refresh()->desenlace);
        [$uno, $dos] = $parto->recienNacidos()->with('paciente')->get()->all();
        $this->assertSame('Recién nacido 1', $uno->paciente->nombres);
        $this->assertNull($dos->paciente_id); // nacido muerto: no se registra como paciente
        $this->assertSame(0, ControlCrecimiento::count()); // sin talla no hay control al nacer

        $cifras = app(ReportesClinicos::class)->programas($this->centro->id, Periodo::entre('2027-03-01', '2027-03-31'))['parto'];
        $this->assertSame(1, $cifras['partos']);
        $this->assertSame(['cesarea' => 1], $cifras['por_tipo']);
        $this->assertSame([1, 1, 1], [$cifras['nacidos_vivos'], $cifras['nacidos_muertos'], $cifras['bajo_peso']]);
    }

    public function test_puerperio_solo_despues_del_parto_y_dentro_de_42_dias(): void
    {
        $embarazo = $this->embarazo(38);
        $partos = app(Partos::class);

        try {
            $partos->registrarPuerperio($embarazo, $this->personal, ['fecha' => today()->toDateString()]);
            $this->fail('Sin parto no hay puerperio.');
        } catch (ValidationException) {
        }

        $this->parto($embarazo);
        $this->travel(5)->days();
        $control = $partos->registrarPuerperio($embarazo, $this->personal, [
            'fecha' => today()->toDateString(), 'lactancia_exclusiva' => true, 'anticoncepcion' => 'implante', 'proximo_control' => today()->addDays(30)->toDateString(),
        ]);
        $this->assertSame([1, 5], [$control->numero, $control->dias_posparto]);

        $cifras = app(ReportesClinicos::class)->programas($this->centro->id, Periodo::entre('2027-03-01', '2027-03-31'))['puerperio'];
        $this->assertSame(['controles' => 1, 'primeros' => 1, 'primeros_precoz' => 1, 'lactancia_exclusiva' => 1, 'con_metodo' => 1], $cifras);

        $this->travel(40)->days();
        $this->expectException(ValidationException::class);
        $partos->registrarPuerperio($embarazo, $this->personal, ['fecha' => today()->toDateString()]);
    }

    public function test_suplementos_segun_el_esquema(): void
    {
        $this->assertSame(14, EsquemaSuplemento::count());
        $nino = Paciente::factory()->create(['fecha_nacimiento' => today()->subDays(200), 'centro_registro_id' => $this->centro->id]);
        $servicio = app(Suplementos::class);

        $estado = collect($servicio->estado($nino))->keyBy(fn ($d) => $d['esquema']->suplemento.$d['esquema']->dosis);
        $this->assertSame(Suplementos::TOCA, $estado['VITA1']['estado']);
        $this->assertSame(Suplementos::TOCA, $estado['CHISPITAS1']['estado']);
        $this->assertSame(Suplementos::PROXIMA, $estado['VITA2']['estado']);

        $this->actingAs($this->enfermera)->post(route('historia.suplementos.store', $nino), ['dosis' => 'VITA|1', 'fecha' => today()->toDateString()])
            ->assertSessionHasNoErrors();
        $this->post(route('historia.suplementos.store', $nino), ['dosis' => 'VITA|1', 'fecha' => today()->toDateString()])->assertSessionHasErrors('dosis');
        $this->post(route('historia.suplementos.store', $nino), ['dosis' => 'NADA|1', 'fecha' => today()->toDateString()])->assertSessionHasErrors('dosis');

        $this->get(route('historia.suplementos', $nino))->assertOk()->assertSee('Entregada')->assertSee('Le toca');
        $this->assertSame(['VITA' => 1], app(ReportesClinicos::class)->programas($this->centro->id, Periodo::entre('2027-03-01', '2027-03-31'))['suplementos']);

        // Un año después, la 1.ª dosis de chispitas ya pasó.
        $this->travel(1)->years();
        $this->assertSame(Suplementos::VENCIDA, collect($servicio->estado($nino))->first(fn ($d) => $d['esquema']->suplemento === 'CHISPITAS' && $d['esquema']->dosis === 1)['estado']);
    }

    public function test_el_importador_de_suplementos_valida_y_reemplaza(): void
    {
        $archivo = tempnam(sys_get_temp_dir(), 'sup');
        file_put_contents($archivo, "suplemento;nombre;dosis;etiqueta;cantidad;edad_dias;edad_maxima_dias\nZINC;Zinc;1;Diarrea;10 días;183;\n");
        $this->assertSame(1, app(ImportadorSuplementos::class)->importar($archivo));
        $this->assertSame(['ZINC'], EsquemaSuplemento::pluck('suplemento')->all());

        file_put_contents($archivo, "suplemento;nombre;dosis;etiqueta;cantidad;edad_dias;edad_maxima_dias\nZINC;Zinc;uno;Diarrea;;183;\n");
        try {
            app(ImportadorSuplementos::class)->importar($archivo);
            $this->fail('Dosis no numérica.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Línea 2', $e->getMessage());
        } finally {
            unlink($archivo);
        }
    }

    public function test_seguimiento_de_faltantes(): void
    {
        // Embarazada con control vencido, niño con control vencido y suplemento que toca, puérpera sin control.
        $embarazo = $this->embarazo(20);
        app(ControlesPrenatales::class)->registrarControl($embarazo, $this->personal, ['fecha' => today()->subWeeks(6)->toDateString()]);

        $nino = Paciente::factory()->create(['fecha_nacimiento' => today()->subDays(400), 'centro_registro_id' => $this->centro->id]);
        app(ControlesCrecimiento::class)->registrar($nino, $this->personal, ['fecha' => today()->subDays(70)->toDateString(), 'peso' => 9, 'talla' => 74, 'medicion' => 'acostado']);

        $otra = Paciente::factory()->create(['sexo' => Sexo::Femenino, 'fecha_nacimiento' => '1995-01-01']);
        $this->madre = $otra;
        $this->parto($this->embarazo(39), ['fecha_hora' => now()->subDays(3)->toDateTimeString()]);

        $faltan = app(Seguimiento::class)->faltantes($this->centro->id);
        $tipos = $faltan->map(fn ($f) => $f['tipo'].':'.$f['paciente']->id)->all();

        $this->assertContains('prenatal:'.$embarazo->paciente_id, $tipos);
        $this->assertContains('crecimiento:'.$nino->id, $tipos);
        $this->assertContains('suplemento:'.$nino->id, $tipos); // a los 400 días: vitamina A y chispitas de 12 meses
        $this->assertContains('puerperio:'.$otra->id, $tipos);

        $this->actingAs($this->enfermera)->get(route('historia.seguimiento'))->assertOk()->assertSee($nino->nombre_completo);
        $this->get(route('historia.seguimiento', ['tipo' => 'puerperio']))->assertOk()->assertSee($otra->nombre_completo)->assertDontSee($nino->nombre_completo);
        $this->actingAs($this->usuarioCon(Rol::Admision, $this->centro))->get(route('historia.seguimiento'))->assertForbidden();
    }

    public function test_aviso_el_dia_antes_del_control_sin_decir_cual(): void
    {
        config(['salud.notificaciones' => ['simulado']]);
        $embarazo = $this->embarazo(20);
        app(ControlesPrenatales::class)->registrarControl($embarazo, $this->personal, [
            'fecha' => today()->toDateString(), 'proximo_control' => today()->addDays(8)->toDateString(),
        ]);

        $recordatorio = app(RecordatorioControles::class);
        $this->assertSame(0, $recordatorio->encolar());

        $this->travel(7)->days();
        $this->assertSame(1, $recordatorio->encolar());
        $this->assertSame(0, $recordatorio->encolar()); // la clave evita repetirlo

        $aviso = Notificacion::sole();
        $this->assertSame(RecordatorioControles::TIPO, $aviso->tipo);
        $this->assertStringContainsString('control de salud', $aviso->texto);
        $this->assertStringNotContainsString('prenatal', $aviso->texto);
        $this->assertStringNotContainsString($this->madre->nombres, $aviso->texto);

        // Sin consentimiento no se avisa.
        $this->madre->update(['acepta_avisos' => false]);
        Notificacion::query()->delete();
        $this->assertSame(0, $recordatorio->encolar());
    }
}
