<?php

namespace App\Support\Cifras;

use App\Models\Centro;
use App\Models\Cifra;
use App\Support\Reportes;
use App\Support\Salud;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * En el centro (modo local): calcula las cifras de los reportes consolidables y las guarda
 * en `cifras`, de donde suben al central con la sincronización. Recalcula los periodos
 * recientes (las consultas se cierran y las recetas se entregan días después).
 */
class GeneradorCifras
{
    public function __construct(private readonly Reportes $reportes) {}

    /**
     * @return int Filas calculadas
     */
    public function generar(int $meses = 2, int $semanas = 3): int
    {
        $centro = Centro::where('codigo', Salud::centro())->first()
            ?? throw new RuntimeException('Esta instalación no tiene su centro ('.Salud::centro().'): sincroniza con el central o créalo primero.');

        $filas = 0;
        foreach ($this->reportes->consolidables() as $reporte) {
            $cantidad = $reporte['periodicidad'] === PeriodoCifras::SEMANA ? $semanas : $meses;

            foreach (PeriodoCifras::recientes($reporte['periodicidad'], $cantidad) as $periodo) {
                $this->guardar($centro, $reporte['clave'], $periodo, ($reporte['generador'])($centro->id, PeriodoCifras::rango($periodo)));
                $filas++;
            }
        }

        return $filas;
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function guardar(Centro $centro, string $reporte, string $periodo, array $datos): void
    {
        DB::transaction(function () use ($centro, $reporte, $periodo, $datos) {
            $cifra = Cifra::firstOrNew(['centro_id' => $centro->id, 'reporte' => $reporte, 'periodo' => $periodo]);
            $cifra->datos = $datos;
            $cifra->generado_en = now();
            $cifra->save();
        });
    }
}
