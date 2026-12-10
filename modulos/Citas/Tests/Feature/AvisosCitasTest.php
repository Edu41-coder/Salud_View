<?php

namespace Modulos\Citas\Tests\Feature;

use App\Enums\Rol;
use App\Models\Centro;
use App\Models\CentroServicio;
use App\Models\Notificacion;
use App\Models\Paciente;
use App\Models\User;
use App\Support\Salud;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modulos\Citas\Enums\CanalCupo;
use Modulos\Citas\Enums\CanalOrigen;
use Modulos\Citas\Enums\EstadoCupo;
use Modulos\Citas\Models\Cita;
use Modulos\Citas\Models\Cupo;
use Modulos\Citas\Models\Horario;
use Modulos\Citas\Services\AtencionTurnos;
use Modulos\Citas\Services\AvisosCitas;
use Modulos\Citas\Services\EmisorTurnos;
use Modulos\Citas\Services\GeneradorCupos;
use Modulos\Citas\Services\ReservadorCitas;
use Tests\TestCase;

/**
 * Etapa 14: avisos del módulo Citas (recordatorio del día anterior, cancelación y «faltan
 * N turnos»).
 */
class AvisosCitasTest extends TestCase
{
    use RefreshDatabase;

    private Centro $centro;

    private Horario $horario;

    private User $admision;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2027-01-04 07:30')); // lunes
        config(['salud.notificaciones' => ['simulado']]);
        $this->centro = Centro::factory()->create(['codigo' => Salud::centro()]);
        $this->horario = Horario::factory()->create(['centro_id' => $this->centro->id, 'dia_semana' => 2, 'vigente_desde' => '2027-01-01']);
        CentroServicio::create(['centro_id' => $this->centro->id, 'servicio_id' => $this->horario->servicio_id, 'prefijo_turno' => 'A', 'activo' => true]);
        app(GeneradorCupos::class)->generar($this->centro, today(), 8);
        $this->admision = $this->usuarioCon(Rol::Admision, $this->centro);
    }

    public function test_recordatorio_del_dia_anterior_y_cancelacion(): void
    {
        $cupos = Cupo::where('canal', CanalCupo::Presencial)->where('estado', EstadoCupo::Libre)->whereDate('fecha', '2027-01-05')->orderBy('hora')->get();
        $reservar = fn (Paciente $p, int $i) => app(ReservadorCitas::class)->reservar($p, $this->centro, $cupos[$i]->id, CanalOrigen::Telefono, null, $this->admision);
        $acepta = fn () => Paciente::factory()->create(['celular' => '71234567', 'acepta_avisos' => true]);

        $this->travelTo(CarbonImmutable::parse('2027-01-03 09:00'));
        $avisada = $reservar($acepta(), 0);
        $cancelada = $reservar($acepta(), 1);
        $reservar(Paciente::factory()->create(['celular' => '71234567', 'acepta_avisos' => false]), 2);
        // Bajada del central: la recuerda el central, no el centro.
        $delCentral = $reservar($acepta(), 3);
        $delCentral->forceFill(['origen' => 'central'])->saveQuietly();

        $this->travelTo(CarbonImmutable::parse('2027-01-04 18:00'));
        $reciente = $reservar($acepta(), 4); // recién sacada: no hace falta recordatorio

        $avisos = app(AvisosCitas::class);
        $this->assertSame(2, $avisos->recordatorios());
        $this->assertSame(0, $avisos->recordatorios()); // repetir no duplica
        $this->artisan('salud:recordar-citas')->assertSuccessful();
        $this->assertEqualsCanonicalizing(["cita-recordatorio:{$avisada->id}", "cita-recordatorio:{$cancelada->id}"], Notificacion::pluck('clave')->all());
        $this->assertNull(Notificacion::where('clave', "cita-recordatorio:{$reciente->id}")->first());

        // Cancelar la cita cancela el aviso que no salió.
        app(ReservadorCitas::class)->cancelar($cancelada);
        $this->assertSame(Notificacion::CANCELADA, Notificacion::where('clave', "cita-recordatorio:{$cancelada->id}")->value('estado'));

        $notificacion = Notificacion::where('clave', "cita-recordatorio:{$avisada->id}")->sole();
        $this->assertStringContainsString('manana 05/01', $notificacion->texto);
        $this->assertStringContainsString($avisada->codigo_corto, $notificacion->texto);
        $this->assertSame('2027-01-05', $notificacion->vence_en->toDateString());
    }

    public function test_avisa_cuando_faltan_tres_turnos(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-05 07:30')); // martes
        $emisor = app(EmisorTurnos::class);
        $pacientes = collect(range(1, 5))->map(fn (int $i) => Paciente::factory()->create(['celular' => '7000000'.$i, 'acepta_avisos' => $i !== 5]));
        $turnos = $pacientes->map(fn (Paciente $p) => $emisor->emitir($p, $this->centro, $this->horario->servicio_id, null, $this->admision));

        $atencion = app(AtencionTurnos::class);
        $this->travelTo(CarbonImmutable::parse('2027-01-05 08:00'));
        $atencion->llamarSiguiente($this->horario->personal);  // llama al 1.º: avisa al 4.º

        $aviso = Notificacion::sole();
        $this->assertSame("turno-cerca:{$turnos[3]->id}", $aviso->clave);
        $this->assertStringContainsString("faltan 3 turnos para el suyo ({$turnos[3]->numero}", $aviso->texto);

        $atencion->finalizar(tap($turnos[0]->fresh(), fn ($t) => $atencion->iniciarAtencion($t)));
        $atencion->llamarSiguiente($this->horario->personal);  // llama al 2.º: el 5.º no aceptó avisos
        $this->assertSame(1, Notificacion::count());

        config(['citas.aviso_turnos_antes' => 0]);
        $this->assertNull(app(AvisosCitas::class)->turnoCerca($turnos[1]->fresh()));
    }
}
