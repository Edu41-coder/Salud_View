<?php

namespace Modulos\Citas\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modulos\Citas\Enums\EstadoTurno;
use Modulos\Citas\Models\Turno;

/**
 * Pantalla de turnos para la TV del pasillo. Solo muestra números y consultorios:
 * nunca nombres ni documentos de los pacientes.
 */
class PantallaController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('pantalla', Turno::class);

        return view('citas::pantalla.index', ['centro' => $request->user()->centro]);
    }

    public function estado(Request $request): JsonResponse
    {
        $this->authorize('pantalla', Turno::class);

        $centroId = $request->user()->centro_id;

        $llamados = Turno::with(['consultorio', 'servicio'])
            ->delDia($centroId)
            ->whereIn('estado', [EstadoTurno::Llamado, EstadoTurno::EnAtencion])
            ->orderByDesc('llamado_en')
            ->limit(6)
            ->get()
            ->map(fn (Turno $t) => [
                // La clave cambia cada vez que se vuelve a llamar: la pantalla lo anuncia de nuevo.
                'clave' => $t->id.':'.$t->veces_llamado,
                'numero' => $t->numero,
                'consultorio' => $t->consultorio->nombre,
                'servicio' => $t->servicio->nombre,
                'anuncio' => $t->anuncio,
                'llamado_en' => $t->llamado_en?->format('H:i'),
            ]);

        $enEspera = Turno::with('servicio')
            ->delDia($centroId)
            ->where('estado', EstadoTurno::EnEspera)
            ->get(['servicio_id'])
            ->groupBy(fn (Turno $t) => $t->servicio->nombre)
            ->map->count();

        return response()->json([
            'hora' => now()->format('H:i'),
            'llamados' => $llamados,
            'en_espera' => $enEspera,
        ]);
    }
}
