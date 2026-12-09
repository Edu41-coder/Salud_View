<?php

namespace App\Http\Controllers;

use App\Enums\Profesion;
use App\Http\Requests\PersonalRequest;
use App\Models\Personal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PersonalController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Personal::class);

        return view('personal.index', [
            'personal' => Personal::with('usuario')
                ->where('centro_id', $request->user()->centro_id)
                ->orderBy('apellidos')->orderBy('nombres')
                ->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Personal::class);

        return view('personal.form', [
            'profesional' => new Personal(['activo' => true]),
            'profesiones' => Profesion::opciones(),
        ]);
    }

    public function store(PersonalRequest $request): RedirectResponse
    {
        $this->authorize('create', Personal::class);

        $profesional = Personal::create($request->validated() + ['centro_id' => $request->user()->centro_id]);

        return redirect()->route('personal.index')->with('exito', "{$profesional->nombre_completo} registrado/a.");
    }

    public function edit(Personal $personal): View
    {
        $this->authorize('update', $personal);

        return view('personal.form', [
            'profesional' => $personal,
            'profesiones' => Profesion::opciones(),
        ]);
    }

    public function update(PersonalRequest $request, Personal $personal): RedirectResponse
    {
        $this->authorize('update', $personal);

        $personal->update($request->validated());

        return redirect()->route('personal.index')->with('exito', "{$personal->nombre_completo} actualizado/a.");
    }
}
