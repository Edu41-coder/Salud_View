<?php

namespace Modulos\HistoriaClinica\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Fecha sugerida para el próximo control (Etapa 15), según config('historia.proximo_control'):
 * a cada edad (gestacional o del niño) le corresponde un intervalo. Es solo una sugerencia:
 * el formulario la muestra y el personal la cambia.
 */
class ProximoControl
{
    public const PRENATAL = 'prenatal';

    public const CRECIMIENTO = 'crecimiento';

    public static function sugerir(string $programa, int $edadDias, CarbonInterface $fecha): ?CarbonImmutable
    {
        foreach (config("historia.proximo_control.{$programa}", []) as [$hasta, $cada]) {
            if ($hasta === null || $edadDias < $hasta) {
                return CarbonImmutable::parse($fecha)->startOfDay()->addDays((int) $cada);
            }
        }

        return null;
    }
}
