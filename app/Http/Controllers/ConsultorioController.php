<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConsultorioRequest;
use App\Models\Consultorio;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ConsultorioController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Consultorio::class);

        return view('consultorios.index', [
            'consultorios' => Consultorio::where('centro_id', $request->user()->centro_id)->orderBy('nombre')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Consultorio::class);

        return view('consultorios.form', ['consultorio' => new Consultorio(['activo' => true])]);
    }

    public function store(ConsultorioRequest $request): RedirectResponse
    {
        $this->authorize('create', Consultorio::class);

        Consultorio::create($request->validated() + ['centro_id' => $request->user()->centro_id]);

        return redirect()->route('consultorios.index')->with('exito', 'Consultorio creado.');
    }

    public function edit(Consultorio $consultorio): View
    {
        $this->authorize('update', $consultorio);

        return view('consultorios.form', ['consultorio' => $consultorio]);
    }

    public function update(ConsultorioRequest $request, Consultorio $consultorio): RedirectResponse
    {
        $this->authorize('update', $consultorio);

        $consultorio->update($request->validated());

        return redirect()->route('consultorios.index')->with('exito', 'Consultorio actualizado.');
    }

    public function destroy(Consultorio $consultorio): RedirectResponse
    {
        $this->authorize('delete', $consultorio);

        $consultorio->delete();

        return redirect()->route('consultorios.index')->with('exito', 'Consultorio eliminado.');
    }
}
