<?php

namespace Modulos\Odontologia\Services;

use App\Enums\GrupoEtario;
use App\Support\Periodo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Atención odontológica del centro: atenciones nuevas y repetidas por grupo de edad,
 * procedimientos e índices CPO-D (desde los 6 años) y ceo-d (menores de 12), con la primera
 * atención del año de cada paciente.
 * Solo cifras sumables: el promedio se calcula al mostrar (suma de piezas / personas).
 */
class ReporteOdontologia
{
    /** @return array<string, mixed> */
    public function cifras(string $centroId, Periodo $periodo): array
    {
        $atenciones = DB::table('odo_atenciones as a')
            ->join('pacientes as p', 'p.id', '=', 'a.paciente_id')
            ->where('a.centro_id', $centroId)
            ->whereBetween('a.fecha', $periodo->rango())
            ->get(['a.id', 'a.fecha', 'a.primera_vez', 'p.fecha_nacimiento',
                'a.cariados', 'a.perdidos', 'a.obturados', 'a.cariados_temporales', 'a.extraccion_temporales', 'a.obturados_temporales']);

        $porEdad = [];
        $cpod = ['personas' => 0, 'c' => 0, 'p' => 0, 'o' => 0];
        $ceod = ['personas' => 0, 'c' => 0, 'e' => 0, 'o' => 0];

        foreach ($atenciones as $a) {
            $grupo = GrupoEtario::para(CarbonImmutable::parse($a->fecha_nacimiento), CarbonImmutable::parse($a->fecha))->value;
            $tipo = $a->primera_vez ? 'nuevas' : 'repetidas';
            $porEdad[$grupo][$tipo] = ($porEdad[$grupo][$tipo] ?? 0) + 1;

            if ($a->primera_vez) {
                $anios = CarbonImmutable::parse($a->fecha_nacimiento)->diffInYears(CarbonImmutable::parse($a->fecha));
                if ($anios >= 6) {
                    $cpod = ['personas' => $cpod['personas'] + 1, 'c' => $cpod['c'] + $a->cariados, 'p' => $cpod['p'] + $a->perdidos, 'o' => $cpod['o'] + $a->obturados];
                }
                if ($anios < 12) {
                    $ceod = ['personas' => $ceod['personas'] + 1, 'c' => $ceod['c'] + $a->cariados_temporales,
                        'e' => $ceod['e'] + $a->extraccion_temporales, 'o' => $ceod['o'] + $a->obturados_temporales];
                }
            }
        }

        $procedimientos = DB::table('odo_procedimientos')
            ->whereIn('atencion_id', $atenciones->pluck('id'))
            ->selectRaw('tipo, COUNT(*) as n')->groupBy('tipo')->pluck('n', 'tipo')
            ->map(fn ($n) => (int) $n)->all();

        return [
            'atenciones' => [
                'nuevas' => $atenciones->where('primera_vez', 1)->count(),
                'repetidas' => $atenciones->where('primera_vez', 0)->count(),
            ],
            'por_edad' => $porEdad,
            'procedimientos' => $procedimientos,
            'cpod' => $cpod,
            'ceod' => $ceod,
        ];
    }
}
