<?php

namespace Modulos\Citas\Tests\Feature;

use App\Enums\Rol;
use App\Models\CentroServicio;
use App\Models\Consultorio;
use App\Models\Personal;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modulos\Citas\Models\Horario;
use Tests\TestCase;

class HorarioTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Personal $medico;

    private Servicio $servicio;

    private Consultorio $consultorio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->usuarioCon(Rol::AdminCentro);
        $centroId = $this->admin->centro_id;

        $this->medico = Personal::factory()->create(['centro_id' => $centroId]);
        $this->servicio = Servicio::factory()->create();
        CentroServicio::create(['centro_id' => $centroId, 'servicio_id' => $this->servicio->id, 'prefijo_turno' => 'A', 'activo' => true]);
        $this->consultorio = Consultorio::factory()->create(['centro_id' => $centroId]);
    }

    private function datos(array $cambios = []): array
    {
        return array_merge([
            'personal_id' => $this->medico->id,
            'servicio_id' => $this->servicio->id,
            'consultorio_id' => $this->consultorio->id,
            'dia_semana' => 1,
            'hora_inicio' => '08:00',
            'hora_fin' => '12:00',
            'duracion_min' => 20,
            'cupos_online' => 4,
            'cupos_presencial' => 6,
            'cupos_prioridad' => 2,
            'vigente_desde' => '2027-01-04',
            'vigente_hasta' => '',
        ], $cambios);
    }

    private function crear(array $cambios = [])
    {
        return $this->actingAs($this->admin)->post(route('citas.horarios.store'), $this->datos($cambios));
    }

    /**
     * Criterio de "terminado" de la Etapa 1: el administrador del centro da de alta
     * un médico con su horario y registra un paciente.
     */
    public function test_flujo_completo_medico_horario_y_paciente(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('personal.store'), [
            'ci' => '4567812', 'nombres' => 'Rosa', 'apellidos' => 'Mamani Quispe',
            'profesion' => 'medico', 'matricula_profesional' => 'LP-7812', 'activo' => 1,
        ])->assertRedirect(route('personal.index'));
        $rosa = Personal::where('ci', '4567812')->sole();

        $this->post(route('citas.horarios.store'), $this->datos(['personal_id' => $rosa->id]))
            ->assertRedirect(route('citas.horarios.index'));

        $this->post(route('pacientes.store'), [
            'sin_documento' => 0, 'ci' => '9876543', 'ci_expedido' => 'LP', 'nombres' => 'Willka',
            'apellido_paterno' => 'Quispe', 'fecha_nacimiento' => '1985-03-02', 'sexo' => 'M', 'idioma' => 'qu',
        ])->assertSessionHasNoErrors();

        $this->get(route('citas.horarios.index'))
            ->assertOk()
            ->assertSee('Lunes')
            ->assertSee('Rosa Mamani Quispe')
            ->assertSee('08:00–12:00');
        $this->get(route('pacientes.index', ['q' => '9876543']))->assertSee('Willka');
    }

    public function test_rechaza_mas_cupos_de_los_que_caben(): void
    {
        // 08:00–12:00 cada 20 min = 12 atenciones; se piden 13.
        $this->crear(['cupos_presencial' => 7])
            ->assertSessionHasErrors(['cupos_presencial' => 'Hay 13 cupos, pero en ese horario caben 12 atenciones de 20 minutos.']);
    }

    public function test_rechaza_que_el_medico_tenga_horarios_superpuestos(): void
    {
        $this->crear()->assertSessionHasNoErrors();

        $otroConsultorio = Consultorio::factory()->create(['centro_id' => $this->admin->centro_id]);
        $this->crear(['hora_inicio' => '11:00', 'hora_fin' => '13:00', 'consultorio_id' => $otroConsultorio->id, 'cupos_online' => 0, 'cupos_presencial' => 4, 'cupos_prioridad' => 0])
            ->assertSessionHasErrors('hora_inicio');
    }

    public function test_rechaza_un_consultorio_ocupado(): void
    {
        $this->crear()->assertSessionHasNoErrors();

        $otroMedico = Personal::factory()->create(['centro_id' => $this->admin->centro_id]);
        $this->crear(['personal_id' => $otroMedico->id, 'hora_inicio' => '10:00', 'hora_fin' => '11:00', 'cupos_online' => 0, 'cupos_presencial' => 3, 'cupos_prioridad' => 0])
            ->assertSessionHasErrors(['consultorio_id' => 'El consultorio ya está ocupado en ese horario.']);
    }

    public function test_permite_horarios_contiguos_y_vigencias_que_no_se_cruzan(): void
    {
        $this->crear(['vigente_hasta' => '2027-03-31'])->assertSessionHasNoErrors();

        // Contiguo: empieza justo cuando termina el otro.
        $this->crear(['hora_inicio' => '12:00', 'hora_fin' => '13:00', 'cupos_online' => 0, 'cupos_presencial' => 3, 'cupos_prioridad' => 0])
            ->assertSessionHasNoErrors();

        // Mismo horario, pero vigente después del primero.
        $this->crear(['vigente_desde' => '2027-04-01'])->assertSessionHasNoErrors();

        $this->assertSame(3, Horario::count());
    }

    public function test_rechaza_personal_y_consultorios_de_otro_centro(): void
    {
        $ajeno = Personal::factory()->create();
        $consultorioAjeno = Consultorio::factory()->create();

        $this->crear(['personal_id' => $ajeno->id, 'consultorio_id' => $consultorioAjeno->id])
            ->assertSessionHasErrors(['personal_id', 'consultorio_id']);
    }

    public function test_rechaza_un_servicio_no_habilitado_en_el_centro(): void
    {
        $this->crear(['servicio_id' => Servicio::factory()->create()->id])
            ->assertSessionHasErrors(['servicio_id' => 'El servicio no está habilitado en este centro.']);
    }

    public function test_al_editar_no_choca_consigo_mismo(): void
    {
        $this->crear()->assertSessionHasNoErrors();
        $horario = Horario::sole();

        $this->put(route('citas.horarios.update', $horario), $this->datos(['hora_fin' => '12:20', 'cupos_presencial' => 7]))
            ->assertSessionHasNoErrors();

        $this->assertSame(7, $horario->fresh()->cupos_presencial);
    }

    public function test_un_medico_no_administra_horarios(): void
    {
        $this->actingAs($this->usuarioCon(Rol::Medico))
            ->get(route('citas.horarios.index'))
            ->assertForbidden();
    }
}
