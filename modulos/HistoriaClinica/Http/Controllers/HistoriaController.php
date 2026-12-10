<?php

namespace Modulos\HistoriaClinica\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Paciente;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modulos\HistoriaClinica\Enums\EstadoConsulta;
use Modulos\HistoriaClinica\Http\Requests\AntecedentesRequest;
use Modulos\HistoriaClinica\Models\Antecedentes;
use Modulos\HistoriaClinica\Models\Consulta;
use Modulos\HistoriaClinica\Policies\ConsultaPolicy;

/**
 * Búsqueda del paciente, su historia (antecedentes y consultas) y los pendientes del
 * profesional. Cada vez que se abre una historia queda anotado en la auditoría.
 */
class HistoriaController extends Controller
{
    public function inicio(Request $request): View
    {
        $this->authorize('historia.acceder');

        $profesional = ConsultaPolicy::profesional($request->user());
        $busqueda = trim((string) $request->query('q'));

        return view('historia::inicio', [
            'profesional' => $profesional,
            'busqueda' => $busqueda,
            'pacientes' => $busqueda === '' ? collect() : Paciente::buscar($busqueda)->orderBy('apellido_paterno')->orderBy('nombres')->limit(25)->get(),
            'pendientes' => Consulta::with(['paciente', 'servicio'])
                ->where('personal_id', $profesional->id)->where('estado', EstadoConsulta::Borrador)
                ->orderBy('atendida_en')->get(),
            'recientes' => Consulta::with(['paciente', 'diagnosticos.cie10'])
                ->where('personal_id', $profesional->id)->where('estado', EstadoConsulta::Cerrada)
                ->latest('cerrada_en')->limit(10)->get(),
        ]);
    }

    public function paciente(Request $request, Paciente $paciente): View
    {
        $this->authorize('historia.acceder');

        $usuario = $request->user();
        $profesional = ConsultaPolicy::profesional($usuario);
        Auditoria::registrar('ver-historia', $paciente);

        // Del centro: las cerradas de todos y los borradores propios.
        $consultas = Consulta::with(['personal', 'servicio', 'diagnosticos.cie10', 'receta'])
            ->where('paciente_id', $paciente->id)
            ->where('centro_id', $usuario->centro_id)
            ->where(fn (Builder $q) => $q->where('estado', EstadoConsulta::Cerrada)->orWhere('personal_id', $profesional->id))
            ->latest('atendida_en')
            ->paginate(15);

        return view('historia::paciente', [
            'paciente' => $paciente,
            'antecedentes' => Antecedentes::where('paciente_id', $paciente->id)->first(),
            'consultas' => $consultas,
            'borradorDeHoy' => $consultas->getCollection()->first(fn (Consulta $c) => ! $c->estaCerrada()
                && $c->personal_id === $profesional->id && $c->atendida_en->isToday()),
        ]);
    }

    public function editarAntecedentes(Paciente $paciente): View
    {
        $this->authorize('historia.acceder');

        return view('historia::antecedentes', [
            'paciente' => $paciente,
            'antecedentes' => Antecedentes::firstOrNew(['paciente_id' => $paciente->id]),
        ]);
    }

    public function guardarAntecedentes(AntecedentesRequest $request, Paciente $paciente): RedirectResponse
    {
        $this->authorize('historia.acceder');

        Antecedentes::updateOrCreate(['paciente_id' => $paciente->id], $request->validated());

        return redirect()->route('historia.paciente', $paciente)->with('exito', 'Antecedentes guardados.');
    }
}
