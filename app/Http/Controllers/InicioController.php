<?php

namespace App\Http\Controllers;

use App\Support\MenuModulos;
use App\Support\Salud;
use Illuminate\Contracts\View\View;

class InicioController extends Controller
{
    public function __invoke(MenuModulos $menu): View
    {
        return view('inicio', [
            'esCentral' => Salud::esCentral(),
            'centro' => Salud::centro(),
            'modulos' => $menu->entradas(),
        ]);
    }
}
