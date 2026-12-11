<?php

namespace Modulos\HistoriaClinica\Services;

use App\Models\Centro;
use App\Notificaciones\Notificador;
use App\Support\Salud;
use Carbon\CarbonImmutable;

/**
 * Aviso por SMS o WhatsApp el día antes del próximo control prenatal, de puerperio o de
 * crecimiento (Etapa 15), solo a quien aceptó avisos. El texto no dice qué control es (no
 * revela un embarazo) ni el nombre del paciente. La clave evita repetirlo.
 */
class RecordatorioControles
{
    public const TIPO = 'historia.control';

    public function __construct(
        private readonly Seguimiento $seguimiento,
        private readonly Notificador $notificador,
    ) {}

    public function encolar(?CarbonImmutable $hoy = null): int
    {
        $hoy ??= CarbonImmutable::today();
        $centro = Centro::where('codigo', Salud::centro())->first();
        if (! $centro || ! config('historia.recordar_controles', true) || $this->notificador->activos() === []) {
            return 0;
        }

        $manana = $hoy->addDay();
        $texto = sprintf('Salud View: %s le recuerda que tiene un control de salud programado para el %s. Acerquese con su carnet.',
            $centro->nombre, $manana->format('d/m/Y'));

        return $this->seguimiento->programados($centro->id, $manana)
            ->filter(fn (array $f) => $this->notificador->avisar($f['paciente'], self::TIPO, $f['clave'], $texto, $manana->endOfDay(), $centro->id))
            ->count();
    }
}
