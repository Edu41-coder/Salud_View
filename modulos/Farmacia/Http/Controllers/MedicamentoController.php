<?php

namespace Modulos\Farmacia\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modulos\Farmacia\Http\Requests\MedicamentoRequest;
use Modulos\Farmacia\Models\Medicamento;

/**
 * Catálogo de medicamentos. No se borran (los usan lotes y recetas): se desactivan.
 */
class MedicamentoController extends Controller
{
    public function index(Request $request): View
    {
        $busqueda = trim((string) $request->query('q'));

        return view('farmacia::medicamentos.index', [
            'busqueda' => $busqueda,
            'medicamentos' => Medicamento::buscar($busqueda)->orderBy('nombre_generico')->orderBy('concentracion')->paginate(30)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('farmacia::medicamentos.form', ['medicamento' => new Medicamento(['activo' => true, 'stock_minimo' => 0])]);
    }

    public function store(MedicamentoRequest $request): RedirectResponse
    {
        Medicamento::create($request->validated());

        return redirect()->route('farmacia.medicamentos.index')->with('exito', 'Medicamento agregado al catálogo.');
    }

    public function edit(Medicamento $medicamento): View
    {
        return view('farmacia::medicamentos.form', ['medicamento' => $medicamento]);
    }

    public function update(MedicamentoRequest $request, Medicamento $medicamento): RedirectResponse
    {
        $medicamento->update($request->validated());

        return redirect()->route('farmacia.medicamentos.index')->with('exito', 'Medicamento actualizado.');
    }
}
