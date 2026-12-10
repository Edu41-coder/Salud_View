<?php

namespace Modulos\Farmacia\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Paciente;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modulos\Farmacia\Http\Requests\DispensarRequest;
use Modulos\Farmacia\Http\Requests\RecetaPapelRequest;
use Modulos\Farmacia\Models\Lote;
use Modulos\Farmacia\Models\Medicamento;
use Modulos\Farmacia\Models\Receta;
use Modulos\Farmacia\Services\Dispensador;
use Modulos\Farmacia\Services\Inventario;
use Modulos\Farmacia\Services\RecepcionRecetas;

/**
 * Recetas por entregar: las de la historia clínica y las que el paciente trae en papel.
 */
class RecetaController extends Controller
{
    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q'));
        $todas = $request->boolean('todas');

        return view('farmacia::recetas.index', [
            'busqueda' => $busqueda,
            'todas' => $todas,
            'recetas' => Receta::with(['paciente', 'prescriptor', 'items'])
                ->where('centro_id', $request->user()->centro_id)
                ->when(! $todas, fn (Builder $q) => $q->abiertas())
                ->when($busqueda !== '', fn (Builder $q) => $q->whereHas('paciente', fn (Builder $p) => $p->buscar($busqueda)))
                ->latest('emitida_en')
                ->paginate(30)->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        $busqueda = trim((string) $request->query('q'));

        return view('farmacia::recetas.papel', [
            'busqueda' => $busqueda,
            'pacientes' => $busqueda === '' ? collect() : Paciente::buscar($busqueda)->orderBy('apellido_paterno')->limit(20)->get(),
            'paciente' => $request->filled('paciente') ? Paciente::find($request->query('paciente')) : null,
            'medicamentos' => Medicamento::activos()->orderBy('nombre_generico')->orderBy('concentracion')->get()
                ->mapWithKeys(fn (Medicamento $m) => [$m->id => $m->nombre])->all(),
        ]);
    }

    public function store(RecetaPapelRequest $request, RecepcionRecetas $recepcion): RedirectResponse
    {
        $datos = $request->validated();
        $receta = $recepcion->enPapel(Paciente::findOrFail($datos['paciente_id']), $request->user()->centro_id, $datos['prescriptor'], $datos['items']);

        return redirect()->route('farmacia.recetas.show', $receta);
    }

    public function show(Request $request, Receta $receta, Inventario $inventario): View
    {
        $this->delCentro($request, $receta);
        Auditoria::registrar('ver', $receta);

        $receta->load(['paciente', 'prescriptor', 'items.medicamento', 'dispensaciones.usuario', 'dispensaciones.movimientos.lote']);

        return view('farmacia::recetas.show', [
            'receta' => $receta,
            // Disponible sin vencer de cada medicamento activo, para elegir qué entregar.
            'medicamentos' => $inventario->existencias($receta->centro_id)->activos()->orderBy('nombre_generico')->orderBy('concentracion')->get()
                ->mapWithKeys(fn (Medicamento $m) => [$m->id => $m->nombre.' — hay '.(int) $m->disponible])->all(),
            'disponible' => Lote::where('centro_id', $receta->centro_id)->disponibles()->reorder()
                ->selectRaw('medicamento_id, sum(cantidad) as total')->groupBy('medicamento_id')->pluck('total', 'medicamento_id'),
        ]);
    }

    public function dispensar(DispensarRequest $request, Receta $receta, Dispensador $dispensador): RedirectResponse
    {
        $this->delCentro($request, $receta);

        $dispensador->dispensar($receta, $request->validated('entregas'), $request->user());

        return redirect()->route('farmacia.recetas.show', $receta)->with('exito', 'Entrega registrada.');
    }

    public function cerrar(Request $request, Receta $receta, Dispensador $dispensador): RedirectResponse
    {
        $this->delCentro($request, $receta);

        $dispensador->cerrar($receta);

        return redirect()->route('farmacia.recetas.index')->with('exito', 'Receta cerrada sin completar.');
    }

    private function delCentro(Request $request, Receta $receta): void
    {
        abort_unless($receta->centro_id === $request->user()->centro_id, 404);
    }
}
