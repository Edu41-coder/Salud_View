<?php

namespace Modulos\Citas\Services;

use App\Models\Notificacion;
use App\Notificaciones\Notificador;
use App\Support\Salud;
use Carbon\CarbonImmutable;
use Modulos\Citas\Enums\EstadoCita;
use Modulos\Citas\Enums\EstadoTurno;
use Modulos\Citas\Models\Cita;
use Modulos\Citas\Models\Turno;

/**
 * Avisos al paciente del módulo Citas (Etapa 14), por la cola del Notificador:
 *
 *  - confirmación de la ficha sacada en línea;
 *  - recordatorio el día anterior: lo envía la instalación que creó la cita (el central
 *    para las de internet, el centro para las de ventanilla), así nunca sale dos veces;
 *  - «faltan N turnos»: el centro avisa al paciente que espera, cuando llaman al turno
 *    que está N lugares antes (sirve con un SMS por la red interna, sin internet).
 *
 * Sin nombres ni documentos: centro, servicio, fecha, hora, código o número de turno.
 */
class AvisosCitas
{
    public const CONFIRMACION = 'citas.confirmacion';

    public const RECORDATORIO = 'citas.recordatorio';

    public const TURNO = 'citas.turno';

    public function __construct(private readonly Notificador $notificador) {}

    public function confirmacion(Cita $cita): ?Notificacion
    {
        $cita->loadMissing(['paciente', 'centro', 'cupo.servicio']);

        return $this->notificador->avisar($cita->paciente, self::CONFIRMACION, "cita-confirmacion:{$cita->id}", sprintf(
            'Salud View: ficha confirmada en %s, %s, %s %s. Codigo %s. Lleve este codigo y su carnet.',
            $cita->centro->nombre, $cita->cupo->servicio->nombre, $cita->cupo->fecha->format('d/m'), substr($cita->cupo->hora, 0, 5), $cita->codigo_corto,
        ), self::momento($cita), $cita->centro_id);
    }

    /**
     * Pone en la cola el recordatorio de las citas de mañana creadas en esta instalación.
     * Se puede repetir: la clave evita los duplicados.
     */
    public function recordatorios(?CarbonImmutable $hoy = null): int
    {
        $manana = ($hoy ?? CarbonImmutable::today())->addDay()->toDateString();

        $citas = Cita::with(['paciente', 'centro', 'cupo.servicio'])
            ->whereIn('estado', [EstadoCita::Reservada, EstadoCita::Confirmada])
            ->where('origen', Salud::identidad())
            ->whereHas('cupo', fn ($q) => $q->whereDate('fecha', $manana))
            ->whereHas('paciente', fn ($q) => $q->where('acepta_avisos', true)->whereNotNull('celular'))
            // Las que se sacaron hace un rato ya tienen su confirmación.
            ->where('created_at', '<', now()->subHours(12))
            ->get();

        return $citas->filter(fn (Cita $cita) => $this->notificador->avisar($cita->paciente, self::RECORDATORIO, "cita-recordatorio:{$cita->id}", sprintf(
            'Salud View: recuerde su ficha manana %s %s en %s, %s. Codigo %s. Si no puede ir, cancele para dejar el cupo a otra persona.',
            $cita->cupo->fecha->format('d/m'), substr($cita->cupo->hora, 0, 5), $cita->centro->nombre, $cita->cupo->servicio->nombre, $cita->codigo_corto,
        ), self::momento($cita), $cita->centro_id))->count();
    }

    /** Al llamar un turno, avisa al que está N lugares después en la misma cola. */
    public function turnoCerca(Turno $llamado): ?Notificacion
    {
        $antes = (int) config('citas.aviso_turnos_antes', 3);
        if ($antes < 1) {
            return null;
        }

        $turno = Turno::delDia($llamado->centro_id)
            ->with(['cita.paciente', 'consultorio'])
            ->where('personal_id', $llamado->personal_id)
            ->where('estado', EstadoTurno::EnEspera)
            ->enOrdenDeAtencion()
            ->skip($antes - 1)
            ->first();

        if (! $turno?->cita?->paciente) {
            return null;
        }

        return $this->notificador->avisar($turno->cita->paciente, self::TURNO, "turno-cerca:{$turno->id}", sprintf(
            'Salud View: faltan %d turnos para el suyo (%s, %s). Acerquese a la sala de espera.',
            $antes, $turno->numero, $turno->consultorio?->nombre ?? 'consultorio',
        ), now()->addHours(2), $turno->centro_id);
    }

    /** La cita se canceló: lo que no salió ya no sirve. */
    public function cancelar(Cita $cita): void
    {
        $this->notificador->cancelar("cita-confirmacion:{$cita->id}");
        $this->notificador->cancelar("cita-recordatorio:{$cita->id}");
    }

    public static function momento(Cita $cita): CarbonImmutable
    {
        return CarbonImmutable::parse($cita->cupo->fecha->toDateString().' '.$cita->cupo->hora);
    }
}
