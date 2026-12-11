<?php

namespace Modulos\HistoriaClinica\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modulos\HistoriaClinica\Services\Seguimiento;

/**
 * Seguimiento materno-infantil (Etapa 15): controles atrasados y suplementos que tocan, para
 * buscar a quien no volvió. Muestra nombres: es una pantalla del personal de salud.
 */
class SeguimientoController extends Controller
{
    public function __invoke(Request $request, Seguimiento $seguimiento): View
    {
        $this->authorize('historia.acceder');

        $tipo = $request->query('tipo');
        $filas = $seguimiento->faltantes($request->user()->centro_id);

        return view('historia::seguimiento', [
            'conteo' => $filas->countBy('tipo')->all(),
            'filas' => array_key_exists((string) $tipo, Seguimiento::ETIQUETAS) ? $filas->where('tipo', $tipo)->values() : $filas,
            'tipo' => $tipo,
        ]);
    }
}
