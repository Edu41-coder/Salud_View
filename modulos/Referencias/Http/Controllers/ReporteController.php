<?php

namespace Modulos\Referencias\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\Csv;
use App\Support\Periodo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modulos\Referencias\Enums\Prioridad;
use Modulos\Referencias\Services\ReporteReferencias;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReporteController extends Controller
{
    public function __invoke(Request $request, ReporteReferencias $reporte): View|StreamedResponse
    {
        $periodo = Periodo::desdeSolicitud($request);
        $datos = $reporte->cifras($request->user()->centro_id, $periodo);

        if ($request->query('formato') === 'csv') {
            $e = $datos['enviadas'];
            $filas = [['Referencias enviadas', 'Cantidad'], ['Total', $e['total']], ['Paciente llegó (sin respuesta)', $e['recibidas']], ['Con contrarreferencia', $e['respondidas']]];
            foreach (Prioridad::cases() as $p) {
                $filas[] = [$p->etiqueta(), $e['por_prioridad'][$p->value] ?? 0];
            }
            $filas[] = [];
            $filas[] = ['Destino', 'Referencias'];
            foreach ($e['por_destino'] as $destino => $n) {
                $filas[] = [$destino, $n];
            }
            $filas[] = [];
            $r = $datos['recibidas'];
            $filas[] = ['Referencias recibidas', 'Cantidad'];
            $filas = [...$filas, ['Total', $r['total']], ['Paciente no llegó', $r['sin_llegar']], ['Con contrarreferencia', $r['respondidas']]];

            return Csv::descargar('referencias-'.$request->user()->centro->codigo.'-'.$periodo->sufijo().'.csv', $filas);
        }

        return view('referencias::reporte', compact('periodo', 'datos'));
    }
}
