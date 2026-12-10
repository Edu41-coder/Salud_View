<?php

namespace Modulos\Farmacia\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\Csv;
use App\Support\Periodo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modulos\Farmacia\Services\ReporteMovimiento;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Movimiento de medicamentos del centro en un periodo (por defecto, el mes en curso).
 * Con ?formato=csv se descarga para Excel.
 */
class ReporteController extends Controller
{
    public function __invoke(Request $request, ReporteMovimiento $reporte): View|StreamedResponse
    {
        $periodo = Periodo::desdeSolicitud($request);
        $datos = $reporte->calcular($request->user()->centro_id, $periodo);

        if ($request->query('formato') === 'csv') {
            $filas = [['Código LINAME', 'Medicamento', 'Unidad', 'Saldo inicial', 'Ingresos', 'Entregas', 'Ajustes', 'Bajas', 'Saldo final', 'Consumo promedio mensual', 'Meses de existencia']];
            foreach ($datos['medicamentos'] as $m) {
                $filas[] = array_values($m);
            }
            $filas[] = [];
            $filas[] = ['Demanda insatisfecha', 'No entregado (recetas cerradas)', 'Pendiente (recetas abiertas)'];
            foreach ($datos['insatisfecha'] as $i) {
                $filas[] = array_values($i);
            }

            return Csv::descargar('movimiento-medicamentos-'.$request->user()->centro->codigo.'-'.$periodo->sufijo().'.csv', $filas);
        }

        return view('farmacia::reporte', compact('periodo', 'datos'));
    }
}
