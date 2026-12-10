<?php

namespace Modulos\Vacunas\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Paciente;
use App\Support\PersonalDeSalud;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modulos\Vacunas\Http\Requests\DosisRequest;
use Modulos\Vacunas\Models\Dosis;
use Modulos\Vacunas\Models\EsquemaDosis;
use Modulos\Vacunas\Services\Carnet;
use Modulos\Vacunas\Services\Vacunacion;

/**
 * Búsqueda, seguimiento de dosis atrasadas y carnet de vacunas del paciente.
 */
class VacunaController extends Controller
{
    public function __construct(private readonly Carnet $carnet, private readonly Vacunacion $vacunacion) {}

    public function inicio(Request $request): View
    {
        $busqueda = trim((string) $request->query('q'));
        $centroId = $request->user()->centro_id;

        // Niños del centro (registrados aquí o vacunados aquí) con dosis atrasadas o que ya tocan.
        $ninos = Paciente::query()
            ->where('fecha_nacimiento', '>=', today()->subMonths((int) config('vacunas.seguimiento_meses', 60)))
            ->where(fn ($q) => $q->where('centro_registro_id', $centroId)
                ->orWhereIn('id', Dosis::select('paciente_id')->where('centro_id', $centroId)))
            ->orderBy('fecha_nacimiento')
            ->limit(500)
            ->get();
        $dosis = Dosis::whereIn('paciente_id', $ninos->pluck('id'))->get()->groupBy('paciente_id');

        $seguimiento = $ninos->map(fn (Paciente $p) => [
            'paciente' => $p,
            'porAplicar' => Carnet::porAplicar($this->carnet->de($p, $dosis->get($p->id, collect()))),
        ])->filter(fn (array $f) => $f['porAplicar'] !== [])->values();

        return view('vacunas::inicio', [
            'busqueda' => $busqueda,
            'pacientes' => $busqueda === '' ? collect() : Paciente::buscar($busqueda)->orderBy('apellido_paterno')->orderBy('nombres')->limit(25)->get(),
            'seguimiento' => $seguimiento,
        ]);
    }

    public function carnet(Paciente $paciente): View
    {
        Auditoria::registrar('ver-vacunas', $paciente);

        return view('vacunas::carnet', [
            'paciente' => $paciente,
            'carnet' => $this->carnet->de($paciente),
            'opciones' => EsquemaDosis::orderBy('orden')->get()
                ->filter(fn (EsquemaDosis $e) => $e->sexo === null || $e->sexo === $paciente->sexo?->value)
                ->mapWithKeys(fn (EsquemaDosis $e) => [$e->id => "{$e->vacuna_nombre} · {$e->etiqueta}"])->all(),
        ]);
    }

    public function store(DosisRequest $request, Paciente $paciente): RedirectResponse
    {
        $esquema = EsquemaDosis::findOrFail($request->validated('dosis_id'));

        $dosis = $this->vacunacion->registrar($paciente, PersonalDeSalud::de($request->user()), [
            'vacuna' => $esquema->vacuna, 'dosis' => $esquema->dosis, ...$request->safe()->only(['fecha', 'lote', 'externa']),
        ]);

        return redirect()->route('vacunas.carnet', $paciente)
            ->with('exito', "{$esquema->vacuna_nombre} ({$esquema->etiqueta}) registrada el {$dosis->fecha->format('d/m/Y')}.");
    }

    public function destroy(Request $request, Dosis $dosis): RedirectResponse
    {
        // Solo el centro que la registró la anula: es el dueño del registro en la red.
        abort_unless($dosis->centro_id === $request->user()->centro_id, 403);

        $this->vacunacion->anular($dosis);

        return redirect()->route('vacunas.carnet', $dosis->paciente_id)->with('exito', 'Dosis anulada.');
    }
}
