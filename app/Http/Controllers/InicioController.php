<?php

namespace App\Http\Controllers;

use App\Support\MenuModulos;
use App\Support\Salud;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class InicioController extends Controller
{
    public function __invoke(Request $request, MenuModulos $menu): View
    {
        return view('inicio', [
            'esCentral' => Salud::esCentral(),
            'centro' => Salud::centro(),
            'modulos' => $menu->entradas($request->user()),
        ]);
    }
}
