<?php

namespace Modulos\Odontologia\Services;

use Illuminate\Validation\ValidationException;
use Modulos\Odontologia\Enums\Hallazgo;

/**
 * Piezas dentales (numeración FDI), validación de las marcas del odontograma e índices.
 *
 *   CPO-D (permanentes): Cariados (caries o extracción indicada), Perdidos (ausentes),
 *   Obturados (obturación o corona). ceo-d (temporales): cariados, extracción indicada,
 *   obturados; un temporal ausente no cuenta (se cae solo).
 *
 * Cada pieza cuenta una vez, en el primer grupo que corresponda (P, C, O).
 */
class Odontograma
{
    public const CARAS = ['O', 'M', 'D', 'V', 'L'];

    /** Filas del odontograma tal como se dibujan (derecha del paciente a la izquierda de la pantalla). */
    public const FILAS = [
        'superior' => [18, 17, 16, 15, 14, 13, 12, 11, 21, 22, 23, 24, 25, 26, 27, 28],
        'superior_temporal' => [55, 54, 53, 52, 51, 61, 62, 63, 64, 65],
        'inferior_temporal' => [85, 84, 83, 82, 81, 71, 72, 73, 74, 75],
        'inferior' => [48, 47, 46, 45, 44, 43, 42, 41, 31, 32, 33, 34, 35, 36, 37, 38],
    ];

    public static function esPieza(int $pieza): bool
    {
        $cuadrante = intdiv($pieza, 10);
        $numero = $pieza % 10;

        return ($cuadrante >= 1 && $cuadrante <= 4 && $numero >= 1 && $numero <= 8)
            || ($cuadrante >= 5 && $cuadrante <= 8 && $numero >= 1 && $numero <= 5);
    }

    public static function esTemporal(int $pieza): bool
    {
        return $pieza >= 51;
    }

    /**
     * Normaliza las marcas enviadas por el formulario: una por pieza y cara (gana la última).
     *
     * @param  iterable<array{pieza: int|string, cara?: string|null, hallazgo: string}>  $marcas
     * @return list<array{pieza: int, cara: ?string, hallazgo: Hallazgo}>
     *
     * @throws ValidationException
     */
    public static function normalizar(iterable $marcas): array
    {
        $limpias = [];
        foreach ($marcas as $marca) {
            $pieza = (int) ($marca['pieza'] ?? 0);
            $hallazgo = Hallazgo::tryFrom((string) ($marca['hallazgo'] ?? ''));
            $cara = filled($marca['cara'] ?? null) ? strtoupper((string) $marca['cara']) : null;

            if (! self::esPieza($pieza) || ! $hallazgo || ($hallazgo->deCara() ? ! in_array($cara, self::CARAS, true) : $cara !== null)) {
                throw ValidationException::withMessages(['hallazgos' => 'El odontograma tiene una marca no válida: revisa la pieza '.$pieza.'.']);
            }

            $limpias["{$pieza}|{$cara}"] = ['pieza' => $pieza, 'cara' => $cara, 'hallazgo' => $hallazgo];
        }

        return array_values($limpias);
    }

    /**
     * @param  list<array{pieza: int, cara: ?string, hallazgo: Hallazgo}>  $marcas
     * @return array{cariados: int, perdidos: int, obturados: int, cariados_temporales: int, extraccion_temporales: int, obturados_temporales: int}
     */
    public static function indices(array $marcas): array
    {
        $porPieza = [];
        foreach ($marcas as $m) {
            $porPieza[$m['pieza']][] = $m['hallazgo'];
        }

        $i = array_fill_keys(['cariados', 'perdidos', 'obturados', 'cariados_temporales', 'extraccion_temporales', 'obturados_temporales'], 0);
        foreach ($porPieza as $pieza => $hallazgos) {
            $tiene = fn (Hallazgo ...$h) => array_intersect(array_map(fn ($x) => $x->value, $hallazgos), array_map(fn ($x) => $x->value, $h)) !== [];

            if (self::esTemporal($pieza)) {
                match (true) {
                    $tiene(Hallazgo::ExtraccionIndicada) => $i['extraccion_temporales']++,
                    $tiene(Hallazgo::Caries) => $i['cariados_temporales']++,
                    $tiene(Hallazgo::Obturado, Hallazgo::Corona) => $i['obturados_temporales']++,
                    default => null,
                };
            } else {
                match (true) {
                    $tiene(Hallazgo::Ausente) => $i['perdidos']++,
                    $tiene(Hallazgo::Caries, Hallazgo::ExtraccionIndicada) => $i['cariados']++,
                    $tiene(Hallazgo::Obturado, Hallazgo::Corona) => $i['obturados']++,
                    default => null,
                };
            }
        }

        return $i;
    }
}
