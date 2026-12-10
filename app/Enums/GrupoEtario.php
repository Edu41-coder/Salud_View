<?php

namespace App\Enums;

use Carbon\CarbonInterface;

/**
 * Grupos de edad de los formularios del SNIS para consulta externa y vigilancia
 * epidemiológica. Si el SNIS cambia sus grupos, se cambian solo aquí.
 *
 * La edad se calcula a la fecha de la atención, no a la de hoy.
 */
enum GrupoEtario: string
{
    use ConEtiquetas;

    case Menor6Meses = '0m';
    case De6MesesA1 = '6m';
    case De1A4 = '1';
    case De5A9 = '5';
    case De10A14 = '10';
    case De15A19 = '15';
    case De20A39 = '20';
    case De40A49 = '40';
    case De50A59 = '50';
    case De60YMas = '60';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Menor6Meses => '< 6 meses',
            self::De6MesesA1 => '6 meses a < 1 año',
            self::De1A4 => '1 a 4',
            self::De5A9 => '5 a 9',
            self::De10A14 => '10 a 14',
            self::De15A19 => '15 a 19',
            self::De20A39 => '20 a 39',
            self::De40A49 => '40 a 49',
            self::De50A59 => '50 a 59',
            self::De60YMas => '60 y más',
        };
    }

    public static function para(CarbonInterface $nacimiento, CarbonInterface $fecha): self
    {
        $edad = $nacimiento->diff($fecha);
        $anios = $edad->invert ? 0 : $edad->y;

        if ($anios === 0) {
            return ! $edad->invert && $edad->m >= 6 ? self::De6MesesA1 : self::Menor6Meses;
        }

        return match (true) {
            $anios < 5 => self::De1A4,
            $anios < 10 => self::De5A9,
            $anios < 15 => self::De10A14,
            $anios < 20 => self::De15A19,
            $anios < 40 => self::De20A39,
            $anios < 50 => self::De40A49,
            $anios < 60 => self::De50A59,
            default => self::De60YMas,
        };
    }
}
