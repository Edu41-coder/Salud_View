<?php

namespace Modulos\Vacunas\Services;

use App\Enums\GrupoEtario;
use App\Support\Periodo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Dosis aplicadas en el centro (sin las copiadas del carnet físico ni las anuladas), por
 * vacuna, dosis y grupo de edad. Solo cifras; sirven tal cual al consolidado municipal.
 */
class ReporteVacunas
{
    /**
     * @return array{total: int, dosis: array<string, array{total: int, grupos: array<string, int>}>}
     */
    public function dosis(string $centroId, Periodo $periodo): array
    {
        $filas = DB::table('vac_dosis as d')
            ->join('pacientes as p', 'p.id', '=', 'd.paciente_id')
            ->where('d.centro_id', $centroId)
            ->where('d.externa', false)
            ->whereNull('d.deleted_at')
            ->whereBetween('d.fecha', [$periodo->desde->toDateString(), $periodo->hasta->toDateString()])
            ->get(['d.vacuna', 'd.dosis', 'd.fecha', 'p.fecha_nacimiento']);

        $dosis = [];
        foreach ($filas as $f) {
            $clave = "{$f->vacuna}|{$f->dosis}";
            $grupo = GrupoEtario::para(CarbonImmutable::parse($f->fecha_nacimiento), CarbonImmutable::parse($f->fecha))->value;
            $dosis[$clave]['total'] = ($dosis[$clave]['total'] ?? 0) + 1;
            $dosis[$clave]['grupos'][$grupo] = ($dosis[$clave]['grupos'][$grupo] ?? 0) + 1;
        }

        return ['total' => $filas->count(), 'dosis' => $dosis];
    }
}
