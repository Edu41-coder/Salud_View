<?php

namespace Modulos\Citas\Http\Controllers;

use App\Enums\Departamento;
use App\Http\Controllers\Controller;
use App\Models\Centro;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modulos\Citas\Http\Requests\FeriadoRequest;
use Modulos\Citas\Models\Feriado;
use Modulos\Citas\Services\AplicadorBloqueos;

class FeriadoController extends Controller
{
    public function __construct(private readonly AplicadorBloqueos $aplicador) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Feriado::class);

        $anio = (int) $request->query('anio', now()->year);

        return view('citas::feriados.index', [
            'anio' => $anio,
            'feriados' => Feriado::whereYear('fecha', $anio)->orderBy('fecha')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Feriado::class);

        return view('citas::feriados.form', ['departamentos' => Departamento::opciones()]);
    }

    public function store(FeriadoRequest $request): RedirectResponse
    {
        $this->authorize('create', Feriado::class);

        $feriado = Feriado::create($request->validated());
        $this->aplicarEnCentros($feriado);

        return redirect()->route('citas.feriados.index', ['anio' => $feriado->fecha->year])
            ->with('exito', 'Feriado registrado. Los cupos libres de ese día quedaron bloqueados.');
    }

    public function destroy(Feriado $feriado): RedirectResponse
    {
        $this->authorize('delete', $feriado);

        $feriado->delete();
        $this->aplicarEnCentros($feriado);

        return redirect()->route('citas.feriados.index', ['anio' => $feriado->fecha->year])
            ->with('exito', 'Feriado eliminado. Los cupos de ese día volvieron a estar disponibles.');
    }

    /**
     * Recalcula los cupos de ese día en los centros afectados.
     */
    private function aplicarEnCentros(Feriado $feriado): void
    {
        Centro::activos()
            ->when($feriado->departamento, fn ($q, $d) => $q->where('departamento', $d->value))
            ->each(fn (Centro $centro) => $this->aplicador->aplicar($centro, $feriado->fecha, $feriado->fecha));
    }
}
