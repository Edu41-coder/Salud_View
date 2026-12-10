<?php

namespace App\Http\Controllers;

use App\Support\Reportes;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Página «Reportes»: los reportes que aportan los módulos activos y que el usuario puede ver.
 */
class ReporteController extends Controller
{
    public function __invoke(Request $request, Reportes $reportes): View
    {
        $grupos = $reportes->para($request->user());
        abort_if($grupos === [], 403);

        return view('reportes.index', ['grupos' => $grupos]);
    }
}
