<?php

namespace Modulos\Vacunas\Services;

use App\Models\Centro;
use App\Models\Paciente;
use App\Notificaciones\Notificador;
use App\Support\Salud;
use Carbon\CarbonImmutable;
use Modulos\Vacunas\Models\Dosis;

/**
 * Aviso a la familia del menor con dosis atrasadas o que ya le tocan (Etapa 14). Lo envía
 * solo el centro donde el niño está registrado (el carnet se comparte, el aviso no), y
 * como mucho uno por mes. El texto no dice qué vacunas ni el nombre del niño.
 */
class RecordatorioVacunas
{
    public const TIPO = 'vacunas.recordatorio';

    public function __construct(
        private readonly Carnet $carnet,
        private readonly Notificador $notificador,
    ) {}

    public function encolar(?CarbonImmutable $hoy = null): int
    {
        $hoy ??= CarbonImmutable::today();
        $centro = Centro::where('codigo', Salud::centro())->first();
        if (! $centro || $this->notificador->activos() === []) {
            return 0;
        }

        $ninos = Paciente::query()
            ->where('centro_registro_id', $centro->id)
            ->where('acepta_avisos', true)->whereNotNull('celular')
            ->where('fecha_nacimiento', '>=', $hoy->subMonths((int) config('vacunas.seguimiento_meses', 60)))
            ->get();
        $dosis = Dosis::whereIn('paciente_id', $ninos->pluck('id'))->get()->groupBy('paciente_id');

        return $ninos
            ->filter(fn (Paciente $nino) => Carnet::porAplicar($this->carnet->de($nino, $dosis->get($nino->id, collect()), $hoy)) !== [])
            ->filter(fn (Paciente $nino) => $this->notificador->avisar($nino, self::TIPO, "vacunas:{$nino->id}:{$hoy->format('Y-m')}", sprintf(
                'Salud View: %s le recuerda que un menor registrado con este numero tiene vacunas pendientes. Acerquese con su carnet de vacunas.',
                $centro->nombre,
            ), null, $centro->id))
            ->count();
    }
}
