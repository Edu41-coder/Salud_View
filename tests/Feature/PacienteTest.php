<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Auditoria;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PacienteTest extends TestCase
{
    use RefreshDatabase;

    private User $ventanilla;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ventanilla = $this->usuarioCon(Rol::Admision);
    }

    private function datos(array $cambios = []): array
    {
        return array_merge([
            'sin_documento' => 0,
            'ci' => '7845123',
            'ci_complemento' => '1b',
            'ci_expedido' => 'LP',
            'nombres' => 'Juana',
            'apellido_paterno' => 'Mamani',
            'apellido_materno' => 'Quispe',
            'fecha_nacimiento' => '1990-05-14',
            'sexo' => 'F',
            'celular' => '71234567',
            'idioma' => 'ay',
        ], $cambios);
    }

    public function test_registra_un_paciente_con_ci(): void
    {
        $this->actingAs($this->ventanilla)->post(route('pacientes.store'), $this->datos());

        $paciente = Paciente::sole();
        $this->assertSame('7845123', $paciente->ci);
        $this->assertSame('1B', $paciente->ci_complemento);
        $this->assertSame('7845123-1B LP', $paciente->documento);
        $this->assertSame($this->ventanilla->centro_id, $paciente->centro_registro_id);
        // origen = instalación que creó el registro (SALUD_CENTRO), no el centro del usuario.
        $this->assertSame('CS-TEST', $paciente->origen);
    }

    public function test_rechaza_un_ci_repetido(): void
    {
        Paciente::factory()->create(['ci' => '7845123', 'ci_complemento' => '1B']);

        $this->actingAs($this->ventanilla)
            ->post(route('pacientes.store'), $this->datos())
            ->assertSessionHasErrors('ci');

        $this->assertSame(1, Paciente::count());
    }

    public function test_el_mismo_ci_con_otro_complemento_es_otra_persona(): void
    {
        Paciente::factory()->create(['ci' => '7845123', 'ci_complemento' => '']);

        $this->actingAs($this->ventanilla)
            ->post(route('pacientes.store'), $this->datos())
            ->assertSessionHasNoErrors();
    }

    public function test_un_paciente_sin_documento_recibe_un_codigo_temporal(): void
    {
        $this->actingAs($this->ventanilla)->post(route('pacientes.store'), $this->datos([
            'sin_documento' => 1, 'ci' => '', 'ci_complemento' => '', 'ci_expedido' => '',
        ]))->assertSessionHasNoErrors();

        $paciente = Paciente::sole();
        $this->assertNull($paciente->ci);
        $this->assertMatchesRegularExpression('/^SD-[A-Z2-9]{4}-[A-Z2-9]{4}$/', $paciente->codigo_temporal);
    }

    public function test_valida_el_celular_boliviano(): void
    {
        $this->actingAs($this->ventanilla)
            ->post(route('pacientes.store'), $this->datos(['celular' => '1234']))
            ->assertSessionHasErrors(['celular' => 'El celular debe tener 8 dígitos y empezar con 6 o 7.']);
    }

    public function test_busca_por_ci_y_por_nombre(): void
    {
        Paciente::factory()->create(['ci' => '5551234', 'nombres' => 'Wara', 'apellido_paterno' => 'Condori', 'apellido_materno' => 'Huanca']);
        Paciente::factory()->create(['ci' => '9998887', 'nombres' => 'Pedro', 'apellido_paterno' => 'Vaca', 'apellido_materno' => 'Rojas']);

        $this->actingAs($this->ventanilla);

        $this->get(route('pacientes.index', ['q' => '5551234']))->assertSee('Wara')->assertDontSee('Vaca');
        $this->get(route('pacientes.index', ['q' => 'wara condori']))->assertSee('5551234')->assertDontSee('9998887');
    }

    public function test_la_auditoria_registra_campos_y_no_valores(): void
    {
        $this->actingAs($this->ventanilla)->post(route('pacientes.store'), $this->datos());
        $paciente = Paciente::sole();

        $this->put(route('pacientes.update', $paciente), $this->datos(['celular' => '69876543']));
        $this->get(route('pacientes.show', $paciente))->assertOk();

        $acciones = Auditoria::where('entidad', 'pacientes')->where('entidad_id', $paciente->id)->pluck('accion')->all();
        $this->assertSame(['crear', 'editar', 'ver'], $acciones);

        $edicion = Auditoria::where('accion', 'editar')->sole();
        $this->assertSame(['campos' => ['celular']], $edicion->detalle);
        $this->assertStringNotContainsString('69876543', json_encode($edicion->detalle));
    }

    public function test_un_medico_ve_pacientes_pero_no_los_registra(): void
    {
        $medico = $this->usuarioCon(Rol::Medico);

        $this->actingAs($medico)->get(route('pacientes.index'))->assertOk();
        $this->actingAs($medico)->post(route('pacientes.store'), $this->datos())->assertForbidden();
    }
}
