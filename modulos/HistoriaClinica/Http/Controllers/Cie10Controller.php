<?php

namespace Modulos\HistoriaClinica\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modulos\HistoriaClinica\Models\Cie10;

/**
 * Búsqueda en el catálogo CIE-10 para el formulario de la consulta (funciona sin internet).
 */
class Cie10Controller extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $this->authorize('historia.acceder');

        $texto = mb_substr(trim((string) $request->query('q')), 0, 60);

        if (mb_strlen($texto) < 2) {
            return response()->json([]);
        }

        return response()->json(
            Cie10::buscar($texto)->orderBy('codigo')->limit(15)->get(['codigo', 'descripcion'])
        );
    }
}
