<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServicioRequest;
use App\Models\Servicio;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ServicioController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Servicio::class);

        return view('admin.servicios.index', ['servicios' => Servicio::orderBy('nombre')->get()]);
    }

    public function create(): View
    {
        $this->authorize('create', Servicio::class);

        return view('admin.servicios.form', ['servicio' => new Servicio(['activo' => true])]);
    }

    public function store(ServicioRequest $request): RedirectResponse
    {
        $this->authorize('create', Servicio::class);

        $servicio = Servicio::create($request->validated());

        return redirect()->route('admin.servicios.index')->with('exito', "Servicio {$servicio->nombre} creado.");
    }

    public function edit(Servicio $servicio): View
    {
        $this->authorize('update', $servicio);

        return view('admin.servicios.form', ['servicio' => $servicio]);
    }

    public function update(ServicioRequest $request, Servicio $servicio): RedirectResponse
    {
        $this->authorize('update', $servicio);

        $servicio->update($request->validated());

        return redirect()->route('admin.servicios.index')->with('exito', "Servicio {$servicio->nombre} actualizado.");
    }
}
