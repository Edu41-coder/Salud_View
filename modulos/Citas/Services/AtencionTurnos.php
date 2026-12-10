<?php

namespace Modulos\Citas\Services;

use App\Events\CitaAtendida;
use App\Models\Personal;
use Illuminate\Support\Facades\DB;
use Modulos\Citas\Enums\EstadoCita;
use Modulos\Citas\Enums\EstadoTurno;
use Modulos\Citas\Exceptions\OperacionNoPermitida;
use Modulos\Citas\Models\Cita;
use Modulos\Citas\Models\Turno;

/**
 * Consultorio: el profesional llama, atiende o marca ausente a sus pacientes.
 *
 *   en_espera → llamado → en_atencion → atendido
 *                  └──→ ausente
 */
class AtencionTurnos
{
    public function __construct(private readonly AvisosCitas $avisos) {}

    /**
     * Turno que el profesional está llamando o atendiendo ahora.
     */
    public function actual(Personal $profesional): ?Turno
    {
        return Turno::delDia($profesional->centro_id)
            ->where('personal_id', $profesional->id)
            ->whereIn('estado', [EstadoTurno::Llamado, EstadoTurno::EnAtencion])
            ->first();
    }

    public function llamarSiguiente(Personal $profesional): Turno
    {
        $turno = DB::transaction(function () use ($profesional) {
            if ($actual = $this->actual($profesional)) {
                throw new OperacionNoPermitida("Termina con el turno {$actual->numero} antes de llamar al siguiente.");
            }

            $siguiente = Turno::delDia($profesional->centro_id)
                ->where('personal_id', $profesional->id)
                ->where('estado', EstadoTurno::EnEspera)
                ->enOrdenDeAtencion()
                ->lockForUpdate()
                ->first();

            if (! $siguiente) {
                throw new OperacionNoPermitida('No hay pacientes en espera.');
            }

            $siguiente->update([
                'estado' => EstadoTurno::Llamado,
                'veces_llamado' => 1,
                'primer_llamado_en' => now(),
                'llamado_en' => now(),
            ]);

            return $siguiente;
        });

        // «Faltan N turnos» al que espera más atrás (si aceptó avisos).
        $this->avisos->turnoCerca($turno);

        return $turno;
    }

    public function volverALlamar(Turno $turno): void
    {
        $this->exigirEstado($turno, EstadoTurno::Llamado, 'volver a llamar');

        $turno->update(['veces_llamado' => $turno->veces_llamado + 1, 'llamado_en' => now()]);
    }

    public function iniciarAtencion(Turno $turno): void
    {
        $this->exigirEstado($turno, EstadoTurno::Llamado, 'atender');

        $turno->update(['estado' => EstadoTurno::EnAtencion]);
    }

    public function finalizar(Turno $turno): void
    {
        $this->exigirEstado($turno, EstadoTurno::EnAtencion, 'finalizar');

        $cita = DB::transaction(function () use ($turno) {
            $turno->update(['estado' => EstadoTurno::Atendido, 'atendido_en' => now()]);

            $cita = Cita::findOrFail($turno->cita_id);
            $cita->update(['estado' => EstadoCita::Atendida]);

            return $cita;
        });

        CitaAtendida::dispatch($cita->id, $cita->paciente_id, $turno->personal_id, $turno->centro_id, $turno->servicio_id);
    }

    public function marcarAusente(Turno $turno): void
    {
        $this->exigirEstado($turno, EstadoTurno::Llamado, 'marcar como ausente');

        DB::transaction(function () use ($turno) {
            $turno->update(['estado' => EstadoTurno::Ausente]);
            Cita::whereKey($turno->cita_id)->firstOrFail()->update(['estado' => EstadoCita::Ausente]);
        });
    }

    private function exigirEstado(Turno $turno, EstadoTurno $esperado, string $accion): void
    {
        if ($turno->estado !== $esperado) {
            throw new OperacionNoPermitida("No se puede {$accion} el turno {$turno->numero}: está «{$turno->estado->etiqueta()}».");
        }
    }
}
