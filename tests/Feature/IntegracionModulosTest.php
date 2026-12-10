<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Centro;
use App\Models\CentroServicio;
use App\Models\Paciente;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modulos\Citas\Models\Horario;
use Modulos\Citas\Models\Turno;
use Modulos\Citas\Services\GeneradorCupos;
use Modulos\HistoriaClinica\Enums\EstadoConsulta;
use Modulos\HistoriaClinica\Models\Consulta;
use Tests\TestCase;

/**
 * Citas e Historia Clínica juntos, sin conocerse: el consultorio muestra el enlace a la
 * historia (AccionesPaciente) y al finalizar la atención (CitaAtendida) la historia deja la
 * consulta pendiente, vinculada a la cita.
 */
class IntegracionModulosTest extends TestCase
{
    use RefreshDatabase;

    public function test_del_consultorio_a_la_historia_clinica(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-04 07:30'));

        $centro = Centro::factory()->create();
        $horario = Horario::factory()->create(['centro_id' => $centro->id, 'dia_semana' => 1, 'vigente_desde' => '2027-01-01']);
        CentroServicio::create(['centro_id' => $centro->id, 'servicio_id' => $horario->servicio_id, 'prefijo_turno' => 'A', 'activo' => true]);
        app(GeneradorCupos::class)->generar($centro, today(), 1);

        $medico = $this->usuarioCon(Rol::Medico, $centro);
        $horario->personal->update(['user_id' => $medico->id]);
        $paciente = Paciente::factory()->create();

        $this->actingAs($this->usuarioCon(Rol::Admision, $centro))
            ->post(route('citas.ventanilla.emitir', $paciente), ['servicio_id' => $horario->servicio_id])
            ->assertSessionHasNoErrors();
        $turno = Turno::sole();

        $this->actingAs($medico)->post(route('citas.consultorio.llamar'))->assertSessionHasNoErrors();
        $this->post(route('citas.consultorio.accion', ['turno' => $turno, 'accion' => 'atender']))->assertSessionHasNoErrors();

        $this->get(route('citas.consultorio.index'))->assertOk()
            ->assertSee($paciente->nombre_completo)
            ->assertSee(route('historia.paciente', $paciente));

        $this->post(route('citas.consultorio.accion', ['turno' => $turno, 'accion' => 'finalizar']))->assertSessionHasNoErrors();

        $consulta = Consulta::sole();
        $this->assertSame($turno->cita_id, $consulta->cita_id);
        $this->assertSame($horario->servicio_id, $consulta->servicio_id);
        $this->assertSame($horario->personal_id, $consulta->personal_id);
        $this->assertSame(EstadoConsulta::Borrador, $consulta->estado);
        $this->get(route('historia.inicio'))->assertOk()->assertSee('Consultas sin cerrar (1)');
    }
}
