<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Departamento;
use App\Enums\TipoCentro;
use App\Http\Controllers\Controller;
use App\Http\Requests\CentroRequest;
use App\Models\Centro;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CentroController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Centro::class);

        return view('admin.centros.index', [
            'centros' => Centro::orderBy('codigo')->paginate(25),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Centro::class);

        return view('admin.centros.form', ['centro' => new Centro(['activo' => true])] + $this->opciones());
    }

    public function store(CentroRequest $request): RedirectResponse
    {
        $this->authorize('create', Centro::class);

        $centro = Centro::create($request->validated());

        return redirect()->route('admin.centros.index')->with('exito', "Centro {$centro->codigo} creado.");
    }

    public function edit(Centro $centro): View
    {
        $this->authorize('update', $centro);

        return view('admin.centros.form', ['centro' => $centro] + $this->opciones());
    }

    public function update(CentroRequest $request, Centro $centro): RedirectResponse
    {
        $this->authorize('update', $centro);

        $centro->update($request->validated());

        return redirect()->route('admin.centros.index')->with('exito', "Centro {$centro->codigo} actualizado.");
    }

    private function opciones(): array
    {
        return [
            'tipos' => TipoCentro::opciones(),
            'departamentos' => Departamento::opciones(),
        ];
    }
}
