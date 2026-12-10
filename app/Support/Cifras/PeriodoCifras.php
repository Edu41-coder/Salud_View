<?php

namespace App\Support\Cifras;

use App\Support\Periodo;
use App\Support\SemanaEpidemiologica;
use Carbon\CarbonImmutable;

/**
 * Periodos de las cifras consolidadas: meses («2026-11») o semanas epidemiológicas
 * («2026-S48»).
 */
final class PeriodoCifras
{
    public const MES = 'mes';

    public const SEMANA = 'semana';

    /**
     * Los últimos $cantidad periodos, del más reciente al más antiguo (incluye el actual).
     *
     * @return list<string>
     */
    public static function recientes(string $periodicidad, int $cantidad): array
    {
        $claves = [];

        if ($periodicidad === self::SEMANA) {
            for ($s = SemanaEpidemiologica::deFecha(today()), $i = 0; $i < $cantidad; $s = $s->anterior(), $i++) {
                $claves[] = sprintf('%d-S%02d', $s->anio, $s->numero);
            }

            return $claves;
        }

        $mes = CarbonImmutable::today()->startOfMonth();
        for ($i = 0; $i < $cantidad; $i++) {
            $claves[] = $mes->subMonthsNoOverflow($i)->format('Y-m');
        }

        return $claves;
    }

    /** El rango de fechas de un periodo, o null si la clave no es válida. */
    public static function rango(string $clave): ?Periodo
    {
        if (preg_match('/^(\d{4})-S(\d{2})$/', $clave, $m)) {
            $semana = SemanaEpidemiologica::desdeTexto("{$m[1]}-{$m[2]}");

            return $semana ? Periodo::entre($semana->inicio->toDateString(), $semana->fin()->toDateString()) : null;
        }

        if (preg_match('/^(\d{4})-(\d{2})$/', $clave, $m) && (int) $m[2] >= 1 && (int) $m[2] <= 12) {
            $inicio = CarbonImmutable::create((int) $m[1], (int) $m[2], 1);

            return Periodo::entre($inicio->toDateString(), $inicio->endOfMonth()->toDateString());
        }

        return null;
    }

    public static function etiqueta(string $clave): string
    {
        if (preg_match('/^(\d{4})-S(\d{2})$/', $clave, $m)) {
            return SemanaEpidemiologica::de((int) $m[1], (int) $m[2])->etiqueta();
        }

        return ucfirst(CarbonImmutable::createFromFormat('!Y-m', $clave)->locale('es')->isoFormat('MMMM [de] YYYY'));
    }
}
