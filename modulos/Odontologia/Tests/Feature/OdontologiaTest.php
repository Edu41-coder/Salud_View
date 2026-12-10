<?php

namespace Modulos\Odontologia\Tests\Feature;

use App\Enums\Profesion;
use App\Enums\Rol;
use App\Models\Centro;
use App\Models\Paciente;
use App\Models\Personal;
use App\Models\User;
use App\Support\Periodo;
use App\Support\Salud;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modulos\Odontologia\Enums\Hallazgo;
use Modulos\Odontologia\Http\Controllers\ReporteController;
use Modulos\Odontologia\Models\Atencion;
use Modulos\Odontologia\Services\Odontograma;
use Modulos\Odontologia\Services\RegistroOdontologico;
use Modulos\Odontologia\Services\ReporteOdontologia;
use Tests\TestCase;

/**
 * Etapa 13: módulo Odontología. Odontograma por pieza y cara, índices CPO-D y ceo-d,
 * quién registra y quién ve.
 */
class OdontologiaTest extends TestCase
{
    use RefreshDatabase;

    private Centro $centro;

    private User $odontologo;

    private Personal $personal;

    private Paciente $paciente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->centro = Centro::factory()->create(['codigo' => Salud::centro()]);
        [$this->odontologo, $this->personal] = $this->profesional(Rol::Medico, Profesion::Odontologia);
        $this->paciente = Paciente::factory()->create(['centro_registro_id' => $this->centro->id, 'fecha_nacimiento' => today()->subYears(8)]);
    }

    public function test_registra_el_odontograma_y_calcula_los_indices(): void
    {
        $marcas = [
            ['pieza' => 16, 'cara' => 'O', 'hallazgo' => 'caries'],
            ['pieza' => 16, 'cara' => 'M', 'hallazgo' => 'caries'],   // misma pieza: cuenta una vez
            ['pieza' => 26, 'cara' => 'O', 'hallazgo' => 'obturado'],
            ['pieza' => 46, 'cara' => null, 'hallazgo' => 'ausente'],
            ['pieza' => 11, 'cara' => 'V', 'hallazgo' => 'sellante'], // no cuenta
            ['pieza' => 55, 'cara' => 'O', 'hallazgo' => 'caries'],
            ['pieza' => 54, 'cara' => null, 'hallazgo' => 'extraccion'],
            ['pieza' => 85, 'cara' => null, 'hallazgo' => 'ausente'],  // temporal ausente: no cuenta
        ];

        $this->actingAs($this->odontologo)
            ->post(route('odontologia.atenciones.store', $this->paciente), [
                'motivo' => 'Dolor en muela superior',
                'hallazgos' => json_encode($marcas),
                'procedimientos' => [['tipo' => 'examen', 'pieza' => ''], ['tipo' => 'obturacion', 'pieza' => '26'], ['tipo' => '', 'pieza' => '']],
            ])
            ->assertRedirect();

        $atencion = Atencion::sole();
        $this->assertTrue($atencion->primera_vez);
        $this->assertSame([1, 1, 1], [$atencion->cariados, $atencion->perdidos, $atencion->obturados]);
        $this->assertSame([1, 1, 0], [$atencion->cariados_temporales, $atencion->extraccion_temporales, $atencion->obturados_temporales]);
        $this->assertSame(3, $atencion->cpod());
        $this->assertSame(8, $atencion->hallazgos()->count());
        $this->assertSame(['examen', 'obturacion'], $atencion->procedimientos()->orderBy('id')->pluck('tipo')->map->value->all());
        $this->assertStringNotContainsString('muela', DB::table('odo_atenciones')->value('motivo'));

        $this->get(route('odontologia.atenciones.show', $atencion))->assertOk()->assertSee('Dolor en muela superior')->assertSee('Obturación · pieza 26');

        // La siguiente atención empieza con este odontograma y ya no es la primera del año.
        $this->get(route('odontologia.atenciones.create', $this->paciente))->assertOk()->assertSee('extraccion');
        $segunda = app(RegistroOdontologico::class)->registrar($this->paciente, $this->personal, ['hallazgos' => []]);
        $this->assertFalse($segunda->primera_vez);
    }

    public function test_rechaza_marcas_no_validas(): void
    {
        foreach ([
            [['pieza' => 19, 'cara' => 'O', 'hallazgo' => 'caries']],     // no existe
            [['pieza' => 59, 'cara' => 'O', 'hallazgo' => 'caries']],     // temporal 5x llega a 55
            [['pieza' => 16, 'cara' => null, 'hallazgo' => 'caries']],    // caries va en una cara
            [['pieza' => 16, 'cara' => 'O', 'hallazgo' => 'ausente']],    // ausente es de la pieza
            [['pieza' => 16, 'cara' => 'X', 'hallazgo' => 'obturado']],
            [['pieza' => 16, 'cara' => 'O', 'hallazgo' => 'implante']],
        ] as $marcas) {
            try {
                Odontograma::normalizar($marcas);
                $this->fail('Se esperaba un error con '.json_encode($marcas));
            } catch (ValidationException) {
                $this->assertTrue(true);
            }
        }

        $this->assertSame(Hallazgo::Obturado, Odontograma::normalizar([
            ['pieza' => '16', 'cara' => 'o', 'hallazgo' => 'caries'], ['pieza' => 16, 'cara' => 'O', 'hallazgo' => 'obturado'],
        ])[0]['hallazgo']);
    }

    public function test_quien_registra_y_quien_ve(): void
    {
        $atencion = app(RegistroOdontologico::class)->registrar($this->paciente, $this->personal, ['hallazgos' => [['pieza' => 16, 'cara' => 'O', 'hallazgo' => 'caries']]]);

        // Médico general y enfermería ven, pero no registran.
        foreach ([[Rol::Medico, Profesion::Medico], [Rol::Enfermeria, Profesion::Enfermeria]] as [$rol, $profesion]) {
            $this->actingAs($this->profesional($rol, $profesion)[0]);
            $this->get(route('odontologia.paciente', $this->paciente))->assertOk()->assertDontSee('Nueva atención');
            $this->get(route('odontologia.atenciones.show', $atencion))->assertOk()->assertDontSee('Corregir');
            $this->get(route('odontologia.atenciones.create', $this->paciente))->assertForbidden();
            $this->post(route('odontologia.atenciones.store', $this->paciente), ['hallazgos' => '[]'])->assertForbidden();
        }

        $this->actingAs($this->usuarioCon(Rol::Admision, $this->centro))->get(route('odontologia.inicio'))->assertForbidden();
        $this->actingAs($this->usuarioCon(Rol::AdminCentro, $this->centro))->get(route('odontologia.reporte'))->assertOk();
    }

    public function test_se_corrige_solo_el_mismo_dia_y_por_su_autor(): void
    {
        $atencion = app(RegistroOdontologico::class)->registrar($this->paciente, $this->personal, ['hallazgos' => []]);

        $this->actingAs($this->odontologo)
            ->put(route('odontologia.atenciones.update', $atencion), ['hallazgos' => json_encode([['pieza' => 36, 'cara' => null, 'hallazgo' => 'ausente']])])
            ->assertRedirect();
        $this->assertSame(1, $atencion->fresh()->perdidos);

        $this->actingAs($this->profesional(Rol::Medico, Profesion::Odontologia)[0])->get(route('odontologia.atenciones.edit', $atencion))->assertForbidden();

        $atencion->update(['fecha' => now()->subDay()]);
        $this->actingAs($this->odontologo)->get(route('odontologia.atenciones.edit', $atencion))->assertForbidden();
    }

    public function test_reporte_con_indices_promedio(): void
    {
        $registro = app(RegistroOdontologico::class);
        $adulto = Paciente::factory()->create(['centro_registro_id' => $this->centro->id, 'fecha_nacimiento' => today()->subYears(30)]);
        $nino = Paciente::factory()->create(['centro_registro_id' => $this->centro->id, 'fecha_nacimiento' => today()->subYears(4)]);

        $registro->registrar($adulto, $this->personal, [
            'hallazgos' => [['pieza' => 16, 'cara' => 'O', 'hallazgo' => 'caries'], ['pieza' => 36, 'cara' => null, 'hallazgo' => 'ausente'], ['pieza' => 46, 'cara' => 'O', 'hallazgo' => 'obturado']],
            'procedimientos' => [['tipo' => 'examen'], ['tipo' => 'profilaxis']],
        ]);
        $registro->registrar($adulto, $this->personal, ['procedimientos' => [['tipo' => 'obturacion', 'pieza' => 16]]]); // repetida: no cuenta en el índice
        $registro->registrar($this->paciente, $this->personal, ['hallazgos' => [['pieza' => 55, 'cara' => 'O', 'hallazgo' => 'caries']]]); // 8 años: CPO-D y ceo-d
        $registro->registrar($nino, $this->personal, ['hallazgos' => [['pieza' => 54, 'cara' => null, 'hallazgo' => 'extraccion']]]);     // 4 años: solo ceo-d

        $datos = app(ReporteOdontologia::class)->cifras($this->centro->id, Periodo::entre(today()->startOfMonth()->toDateString(), today()->toDateString()));

        $this->assertSame(['nuevas' => 3, 'repetidas' => 1], $datos['atenciones']);
        $this->assertSame(['nuevas' => 1, 'repetidas' => 1], $datos['por_edad']['20']);
        $this->assertSame(['personas' => 2, 'c' => 1, 'p' => 1, 'o' => 1], $datos['cpod']);
        $this->assertSame(['personas' => 2, 'c' => 1, 'e' => 1, 'o' => 0], $datos['ceod']);
        $this->assertEquals(['examen' => 1, 'profilaxis' => 1, 'obturacion' => 1], $datos['procedimientos']);
        $this->assertSame(1.5, ReporteController::promedio($datos['cpod']));
        $this->assertNull(ReporteController::promedio(['personas' => 0, 'c' => 0]));

        $this->actingAs($this->odontologo)->get(route('odontologia.reporte'))->assertOk()->assertSee('1,5')->assertDontSee($adulto->nombres);
    }

    /** @return array{0: User, 1: Personal} */
    private function profesional(Rol $rol, Profesion $profesion): array
    {
        $usuario = $this->usuarioCon($rol, $this->centro);
        $personal = Personal::factory()->create(['centro_id' => $this->centro->id, 'user_id' => $usuario->id, 'profesion' => $profesion]);

        return [$usuario, $personal];
    }
}
