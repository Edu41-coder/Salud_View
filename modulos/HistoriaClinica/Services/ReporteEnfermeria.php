<?php

namespace Modulos\HistoriaClinica\Services;

use App\Enums\GrupoEtario;
use App\Enums\Sexo;
use App\Support\Periodo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Modulos\HistoriaClinica\Enums\ProcedimientoEnfermeria;

/**
 * Atención de enfermería del centro (Etapa 18): atenciones nuevas y repetidas por grupo de
 * edad y sexo, y procedimientos. Solo cifras sumables: sirven tal cual al consolidado.
 */
class ReporteEnfermeria
{
    /** @return array{nuevas: array<string, array<string, int>>, repetidas: array<string, array<string, int>>, totales: array<string, int>, procedimientos: array<string, int>} */
    public function cifras(string $centroId, Periodo $periodo): array
    {
        $atenciones = DB::table('hcl_atenciones_enfermeria as a')
            ->join('pacientes as p', 'p.id', '=', 'a.paciente_id')
            ->where('a.centro_id', $centroId)
            ->whereBetween('a.atendida_en', $periodo->rango())
            ->get(['a.id', 'a.atendida_en', 'a.primera_vez', 'a.receta_emitida_en', 'p.fecha_nacimiento', 'p.sexo']);

        $vacia = [];
        foreach (GrupoEtario::cases() as $grupo) {
            foreach (Sexo::cases() as $sexo) {
                $vacia[$grupo->value][$sexo->value] = 0;
            }
        }
        $matrices = ['nuevas' => $vacia, 'repetidas' => $vacia];

        foreach ($atenciones as $a) {
            $grupo = GrupoEtario::para(CarbonImmutable::parse($a->fecha_nacimiento), CarbonImmutable::parse($a->atendida_en))->value;
            $tipo = $a->primera_vez ? 'nuevas' : 'repetidas';
            if (isset($matrices[$tipo][$grupo][$a->sexo])) {
                $matrices[$tipo][$grupo][$a->sexo]++;
            }
        }

        $porTipo = DB::table('hcl_enfermeria_procedimientos')
            ->whereIn('atencion_id', $atenciones->pluck('id'))
            ->selectRaw('tipo, COUNT(*) as n')->groupBy('tipo')->pluck('n', 'tipo');

        $procedimientos = [];
        foreach (ProcedimientoEnfermeria::cases() as $p) {
            $procedimientos[$p->value] = (int) ($porTipo[$p->value] ?? 0);
        }

        $nuevas = $atenciones->filter(fn ($a) => (bool) $a->primera_vez)->count();

        return [
            ...$matrices,
            'totales' => [
                'nuevas' => $nuevas,
                'repetidas' => $atenciones->count() - $nuevas,
                'total' => $atenciones->count(),
                'con_receta' => $atenciones->whereNotNull('receta_emitida_en')->count(),
            ],
            'procedimientos' => $procedimientos,
        ];
    }
}
