<?php

namespace Modulos\Citas\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modulos\Citas\Models\Encuesta;
use Modulos\Citas\Models\Turno;

/**
 * Encuesta de satisfacción en una tablet o pantalla táctil de la sala de espera:
 * una pregunta, cuatro botones, sin datos de la persona. Funciona sin internet.
 */
class EncuestaController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('pantalla', Turno::class);

        return view('citas::encuesta.index', [
            'centro' => $request->user()->centro,
            'respuestas' => Encuesta::RESPUESTAS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('pantalla', Turno::class);

        $datos = $request->validate(['puntaje' => ['required', 'integer', 'between:1,4']]);

        Encuesta::create([
            'centro_id' => $request->user()->centro_id,
            'fecha' => today(),
            'puntaje' => $datos['puntaje'],
        ]);

        return redirect()->route('citas.encuesta.index')->with('gracias', true);
    }
}
