<?php

namespace Modulos\Odontologia\Http\Controllers;

use App\Enums\GrupoEtario;
use App\Http\Controllers\Controller;
use App\Support\Csv;
use App\Support\Periodo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modulos\Odontologia\Enums\Procedimiento;
use Modulos\Odontologia\Services\ReporteOdontologia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReporteController extends Controller
{
    public function __invoke(Request $request, ReporteOdontologia $reporte): View|StreamedResponse
    {
        $periodo = Periodo::desdeSolicitud($request);
        $datos = $reporte->cifras($request->user()->centro_id, $periodo);

        if ($request->query('formato') === 'csv') {
            $filas = [['Grupo de edad', 'Nuevas', 'Repetidas']];
            foreach (GrupoEtario::cases() as $g) {
                $filas[] = [$g->etiqueta(), $datos['por_edad'][$g->value]['nuevas'] ?? 0, $datos['por_edad'][$g->value]['repetidas'] ?? 0];
            }
            $filas[] = [];
            $filas[] = ['Procedimiento', 'Cantidad'];
            foreach (Procedimiento::cases() as $p) {
                $filas[] = [$p->etiqueta(), $datos['procedimientos'][$p->value] ?? 0];
            }
            $filas[] = [];
            $filas[] = ['Índice', 'Personas', 'C', 'P / e', 'O', 'Promedio'];
            $filas[] = ['CPO-D', $datos['cpod']['personas'], $datos['cpod']['c'], $datos['cpod']['p'], $datos['cpod']['o'], self::promedio($datos['cpod'])];
            $filas[] = ['ceo-d', $datos['ceod']['personas'], $datos['ceod']['c'], $datos['ceod']['e'], $datos['ceod']['o'], self::promedio($datos['ceod'])];

            return Csv::descargar('odontologia-'.$request->user()->centro->codigo.'-'.$periodo->sufijo().'.csv', $filas);
        }

        return view('odontologia::reporte', compact('periodo', 'datos'));
    }

    /** Promedio del índice: piezas afectadas / personas examinadas. */
    public static function promedio(array $indice): ?float
    {
        $personas = $indice['personas'] ?? 0;
        $piezas = array_sum(array_diff_key($indice, ['personas' => true]));

        return $personas > 0 ? round($piezas / $personas, 1) : null;
    }
}
