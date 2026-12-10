<?php

namespace Modulos\Farmacia\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modulos\Farmacia\Http\Requests\AjusteRequest;
use Modulos\Farmacia\Http\Requests\IngresoRequest;
use Modulos\Farmacia\Models\Lote;
use Modulos\Farmacia\Models\Medicamento;
use Modulos\Farmacia\Models\Movimiento;
use Modulos\Farmacia\Services\Inventario;

/**
 * Existencias del centro, kárdex por medicamento, ingresos, ajustes y bajas.
 */
class InventarioController extends Controller
{
    public function __construct(private readonly Inventario $inventario) {}

    public function index(Request $request): View
    {
        $centroId = $request->user()->centro_id;
        $busqueda = trim((string) $request->query('q'));

        $medicamentos = $this->inventario->existencias($centroId)
            ->buscar($busqueda)
            ->when(! $request->boolean('todos'), fn ($q) => $q->whereHas('lotes', fn ($l) => $l->where('centro_id', $centroId)->where('cantidad', '>', 0)))
            ->orderBy('nombre_generico')->orderBy('concentracion')
            ->paginate(40)->withQueryString();

        return view('farmacia::inventario.index', ['medicamentos' => $medicamentos, 'busqueda' => $busqueda, 'todos' => $request->boolean('todos')]);
    }

    public function kardex(Request $request, Medicamento $medicamento): View
    {
        $centroId = $request->user()->centro_id;

        return view('farmacia::inventario.kardex', [
            'medicamento' => $medicamento,
            'lotes' => Lote::where('centro_id', $centroId)->where('medicamento_id', $medicamento->id)
                ->where('cantidad', '>', 0)->orderBy('vencimiento')->get(),
            'movimientos' => Movimiento::with(['lote', 'usuario'])
                ->where('centro_id', $centroId)->where('medicamento_id', $medicamento->id)
                ->latest('created_at')->paginate(30),
        ]);
    }

    public function crearIngreso(): View
    {
        return view('farmacia::inventario.ingreso', [
            'medicamentos' => Medicamento::activos()->orderBy('nombre_generico')->orderBy('concentracion')->get()
                ->mapWithKeys(fn (Medicamento $m) => [$m->id => $m->nombre])->all(),
        ]);
    }

    public function guardarIngreso(IngresoRequest $request): RedirectResponse
    {
        $filas = $this->inventario->ingresar($request->user()->centro_id, $request->validated('documento'), $request->validated('filas'), $request->user());

        return redirect()->route('farmacia.existencias.index')->with('exito', "Ingreso registrado: {$filas} lotes.");
    }

    public function ajustar(AjusteRequest $request, Lote $lote): RedirectResponse
    {
        abort_unless($lote->centro_id === $request->user()->centro_id, 404);

        $datos = $request->validated();
        if ($datos['tipo'] === 'baja') {
            $this->inventario->darDeBaja($lote, (int) $datos['cantidad'], $datos['motivo'], $request->user());
        } else {
            $this->inventario->ajustar($lote, (int) $datos['cantidad'], $datos['motivo'], $request->user());
        }

        return redirect()->route('farmacia.existencias.kardex', $lote->medicamento_id)
            ->with('exito', $datos['tipo'] === 'baja' ? "Baja registrada del lote {$lote->numero}." : "Lote {$lote->numero} ajustado.");
    }
}
