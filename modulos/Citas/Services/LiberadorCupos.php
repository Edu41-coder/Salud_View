<?php

namespace Modulos\Citas\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Modulos\Citas\Enums\CanalCupo;
use Modulos\Citas\Enums\EstadoCupo;
use Modulos\Citas\Models\Cupo;

/**
 * Desde la hora de corte, los cupos en línea del día que nadie reservó pasan a la
 * ventanilla (presencial). La regla depende solo de la fecha y la hora, así que el
 * central y el centro llegan al mismo resultado aunque estén desconectados.
 */
class LiberadorCupos
{
    /**
     * @return int Cantidad de cupos liberados.
     */
    public function liberar(?CarbonInterface $ahora = null): int
    {
        $ahora = CarbonImmutable::parse($ahora ?? now());

        if (! $this->pasoLaHoraDeCorte($ahora)) {
            // Aun antes del corte se liberan los de días anteriores que hayan quedado.
            $hastaFecha = $ahora->subDay()->toDateString();
        } else {
            $hastaFecha = $ahora->toDateString();
        }

        return Cupo::where('canal', CanalCupo::Online->value)
            ->where('estado', EstadoCupo::Libre->value)
            ->where('fecha', '<=', $hastaFecha)
            ->update([
                'canal' => CanalCupo::Presencial->value,
                'liberado_en' => $ahora,
                'sincronizado_en' => null,
                'updated_at' => $ahora,
            ]);
    }

    public function pasoLaHoraDeCorte(CarbonInterface $ahora): bool
    {
        return $ahora->format('H:i') >= substr((string) config('citas.hora_corte'), 0, 5);
    }
}
