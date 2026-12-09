<?php

namespace Modulos\Citas\database\seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Modulos\Citas\Models\Feriado;

/**
 * Feriados nacionales y departamentales de Bolivia para el año actual y el siguiente.
 * Es un dato base (también en producción). El administrador central debe revisarlos
 * cada año: un decreto puede trasladar o agregar feriados.
 */
class FeriadosSeeder extends Seeder
{
    /** mes-día => descripción */
    private const NACIONALES_FIJOS = [
        '01-01' => 'Año Nuevo',
        '01-22' => 'Día del Estado Plurinacional',
        '05-01' => 'Día del Trabajo',
        '06-21' => 'Año Nuevo Andino Amazónico',
        '08-06' => 'Día de la Independencia',
        '11-02' => 'Día de Todos los Difuntos',
        '12-25' => 'Navidad',
    ];

    /** departamento => [mes-día, descripción] */
    private const DEPARTAMENTALES = [
        'OR' => ['02-10', 'Aniversario de Oruro'],
        'TJ' => ['04-15', 'Aniversario de Tarija'],
        'CH' => ['05-25', 'Aniversario de Chuquisaca'],
        'LP' => ['07-16', 'Aniversario de La Paz'],
        'CB' => ['09-14', 'Aniversario de Cochabamba'],
        'SC' => ['09-24', 'Aniversario de Santa Cruz'],
        'PD' => ['09-24', 'Aniversario de Pando'],
        'PT' => ['11-10', 'Aniversario de Potosí'],
        'BN' => ['11-18', 'Aniversario del Beni'],
    ];

    public function run(): void
    {
        foreach ([now()->year, now()->year + 1] as $anio) {
            foreach (self::feriadosDelAnio($anio) as [$fecha, $descripcion, $departamento]) {
                Feriado::firstOrCreate(
                    ['fecha' => $fecha, 'departamento' => $departamento],
                    ['descripcion' => $descripcion],
                );
            }
        }
    }

    /**
     * @return list<array{0: string, 1: string, 2: ?string}> [fecha, descripción, departamento]
     */
    public static function feriadosDelAnio(int $anio): array
    {
        $pascua = self::pascua($anio);
        $feriados = [];

        foreach (self::NACIONALES_FIJOS as $mesDia => $descripcion) {
            $feriados[] = ["{$anio}-{$mesDia}", $descripcion, null];
        }

        $feriados[] = [$pascua->subDays(48)->toDateString(), 'Lunes de Carnaval', null];
        $feriados[] = [$pascua->subDays(47)->toDateString(), 'Martes de Carnaval', null];
        $feriados[] = [$pascua->subDays(2)->toDateString(), 'Viernes Santo', null];
        $feriados[] = [$pascua->addDays(60)->toDateString(), 'Corpus Christi', null];

        foreach (self::DEPARTAMENTALES as $departamento => [$mesDia, $descripcion]) {
            $feriados[] = ["{$anio}-{$mesDia}", $descripcion, $departamento];
        }

        usort($feriados, fn ($a, $b) => $a[0] <=> $b[0]);

        return $feriados;
    }

    /**
     * Domingo de Pascua (algoritmo gregoriano anónimo / Meeus).
     */
    public static function pascua(int $anio): CarbonImmutable
    {
        $a = $anio % 19;
        $b = intdiv($anio, 100);
        $c = $anio % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $mes = intdiv($h + $l - 7 * $m + 114, 31);
        $dia = (($h + $l - 7 * $m + 114) % 31) + 1;

        return CarbonImmutable::create($anio, $mes, $dia);
    }
}
