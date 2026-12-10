<?php

namespace Modulos\Farmacia\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modulos\Farmacia\Enums\EstadoReceta;
use Modulos\Farmacia\Enums\TipoMovimiento;
use Modulos\Farmacia\Models\Movimiento;
use Modulos\Farmacia\Models\Receta;
use Modulos\Farmacia\Services\Inventario;

/**
 * Tablero de la farmacia: recetas por entregar, alertas de existencias y cifras del mes.
 */
class InicioController extends Controller
{
    public function __invoke(Request $request, Inventario $inventario): View
    {
        $centroId = $request->user()->centro_id;
        $mes = [now()->startOfMonth(), now()->endOfMonth()];

        $recetasDelMes = Receta::where('centro_id', $centroId)->whereBetween('emitida_en', $mes)
            ->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado');
        $recibidas = (int) $recetasDelMes->sum();

        return view('farmacia::inicio', [
            'abiertas' => Receta::where('centro_id', $centroId)->abiertas()->count(),
            'alertas' => $inventario->alertas($centroId),
            'mes' => [
                'recibidas' => $recibidas,
                'completas' => (int) ($recetasDelMes[EstadoReceta::Completa->value] ?? 0),
                'porcentaje' => $recibidas ? round(100 * ($recetasDelMes[EstadoReceta::Completa->value] ?? 0) / $recibidas) : null,
                'unidades' => -1 * (int) Movimiento::where('centro_id', $centroId)->where('tipo', TipoMovimiento::Dispensacion)
                    ->whereBetween('created_at', $mes)->sum('cantidad'),
            ],
        ]);
    }
}
