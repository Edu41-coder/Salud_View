<?php

namespace Modulos\Citas\Services;

use Modulos\Citas\Enums\CanalCupo;

/**
 * Decide qué canal le toca a cada cupo de un horario, intercalándolos:
 * con 4 en línea, 6 presenciales y 2 de prioridad, los en línea no quedan
 * todos al principio de la mañana.
 */
class RepartoCanales
{
    /**
     * @param  array<string, int>  $cuotas  valor de CanalCupo => cantidad
     * @return list<CanalCupo> un canal por cupo, en orden de hora
     */
    public function distribuir(array $cuotas): array
    {
        $cuotas = array_filter($cuotas, fn (int $n) => $n > 0);
        $total = array_sum($cuotas);
        $asignados = array_fill_keys(array_keys($cuotas), 0);
        $orden = [];

        for ($i = 0; $i < $total; $i++) {
            $elegido = null;
            $mayorAtraso = -INF;

            // Elige el canal más "atrasado" respecto de su proporción ideal.
            foreach ($cuotas as $canal => $cantidad) {
                if ($asignados[$canal] >= $cantidad) {
                    continue;
                }

                $atraso = $cantidad * ($i + 1) / $total - $asignados[$canal];
                if ($atraso > $mayorAtraso) {
                    $mayorAtraso = $atraso;
                    $elegido = $canal;
                }
            }

            $asignados[$elegido]++;
            $orden[] = CanalCupo::from($elegido);
        }

        return $orden;
    }
}
