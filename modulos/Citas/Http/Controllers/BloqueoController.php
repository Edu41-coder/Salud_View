<?php

namespace Modulos\Citas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Personal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modulos\Citas\Http\Requests\BloqueoRequest;
use Modulos\Citas\Models\Bloqueo;
use Modulos\Citas\Services\AplicadorBloqueos;

/**
 * Ausencias del personal (vacaciones, capacitación, licencia).
 */
class BloqueoController extends Controller
{
    public function __construct(private readonly AplicadorBloqueos $aplicador) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Bloqueo::class);

        return view('citas::bloqueos.index', [
            'bloqueos' => Bloqueo::with('personal')
                ->where('centro_id', $request->user()->centro_id)
                ->where('hasta', '>=', now()->startOfDay())
                ->orderBy('desde')
                ->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Bloqueo::class);

        return view('citas::bloqueos.form', [
            'profesionales' => Personal::activos()->where('centro_id', $request->user()->centro_id)
                ->orderBy('apellidos')->get()
                ->mapWithKeys(fn (Personal $p) => [$p->id => "{$p->apellidos}, {$p->nombres}"])->all(),
        ]);
    }

    public function store(BloqueoRequest $request): RedirectResponse
    {
        $this->authorize('create', Bloqueo::class);

        $bloqueo = Bloqueo::create($request->validated() + ['centro_id' => $request->user()->centro_id]);
        $resultado = $this->aplicador->aplicar($request->user()->centro, $bloqueo->desde, $bloqueo->hasta);

        return redirect()->route('citas.bloqueos.index')
            ->with('exito', "Ausencia registrada. {$resultado['bloqueados']} cupos libres quedaron bloqueados.");
    }

    public function destroy(Request $request, Bloqueo $bloqueo): RedirectResponse
    {
        $this->authorize('delete', $bloqueo);

        $bloqueo->delete();
        $resultado = $this->aplicador->aplicar($request->user()->centro, $bloqueo->desde, $bloqueo->hasta);

        return redirect()->route('citas.bloqueos.index')
            ->with('exito', "Ausencia eliminada. {$resultado['liberados']} cupos volvieron a estar disponibles.");
    }
}
