<?php

namespace App\Http\Controllers;

use App\Http\Requests\CentroServicioRequest;
use App\Models\CentroServicio;
use App\Models\Servicio;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Servicios que ofrece el centro del usuario, con su letra de turno.
 */
class CentroServicioController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', CentroServicio::class);

        return view('centro-servicios.index', [
            'centroServicios' => CentroServicio::with('servicio')
                ->where('centro_id', $request->user()->centro_id)
                ->orderBy('prefijo_turno')
                ->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', CentroServicio::class);

        return view('centro-servicios.form', [
            'centroServicio' => new CentroServicio(['activo' => true]),
            'servicios' => $this->servicios(),
        ]);
    }

    public function store(CentroServicioRequest $request): RedirectResponse
    {
        $this->authorize('create', CentroServicio::class);

        CentroServicio::create($request->validated() + ['centro_id' => $request->user()->centro_id]);

        return redirect()->route('centro-servicios.index')->with('exito', 'Servicio habilitado en el centro.');
    }

    public function edit(CentroServicio $centroServicio): View
    {
        $this->authorize('update', $centroServicio);

        return view('centro-servicios.form', [
            'centroServicio' => $centroServicio,
            'servicios' => $this->servicios(),
        ]);
    }

    public function update(CentroServicioRequest $request, CentroServicio $centroServicio): RedirectResponse
    {
        $this->authorize('update', $centroServicio);

        $centroServicio->update($request->validated());

        return redirect()->route('centro-servicios.index')->with('exito', 'Servicio actualizado.');
    }

    /** @return array<string, string> */
    private function servicios(): array
    {
        return Servicio::activos()->orderBy('nombre')->pluck('nombre', 'id')->all();
    }
}
