<?php

namespace Modulos\HistoriaClinica\Http\Controllers;

use App\Enums\Sexo;
use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Paciente;
use App\Support\AccionesPaciente;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modulos\HistoriaClinica\Enums\EstadoConsulta;
use Modulos\HistoriaClinica\Http\Requests\AntecedentesRequest;
use Modulos\HistoriaClinica\Models\Antecedentes;
use Modulos\HistoriaClinica\Models\AtencionEnfermeria;
use Modulos\HistoriaClinica\Models\Consulta;
use Modulos\HistoriaClinica\Models\ControlCrecimiento;
use Modulos\HistoriaClinica\Models\Embarazo;
use Modulos\HistoriaClinica\Models\Preconsulta;
use Modulos\HistoriaClinica\Policies\ConsultaPolicy;
use Modulos\HistoriaClinica\Services\ControlesCrecimiento;

/**
 * Búsqueda del paciente, su historia (antecedentes, consultas, preconsultas, atenciones de
 * enfermería, embarazos y crecimiento) y los pendientes del profesional. Enfermería ve todo menos las consultas.
 * Cada vez que se abre una historia queda anotado en la auditoría.
 */
class HistoriaController extends Controller
{
    public function inicio(Request $request): View
    {
        $this->authorize('historia.acceder');

        $usuario = $request->user();
        $personal = ConsultaPolicy::personalDeSalud($usuario);
        $profesional = ConsultaPolicy::profesional($usuario);
        $busqueda = trim((string) $request->query('q'));

        return view('historia::inicio', [
            'personal' => $personal,
            'esMedico' => $profesional !== null,
            'busqueda' => $busqueda,
            'pacientes' => $busqueda === '' ? collect() : Paciente::buscar($busqueda)->orderBy('apellido_paterno')->orderBy('nombres')->limit(25)->get(),
            'pendientes' => $profesional ? Consulta::with(['paciente', 'servicio'])
                ->where('personal_id', $profesional->id)->where('estado', EstadoConsulta::Borrador)
                ->orderBy('atendida_en')->get() : collect(),
            'recientes' => $profesional ? Consulta::with(['paciente', 'diagnosticos.cie10'])
                ->where('personal_id', $profesional->id)->where('estado', EstadoConsulta::Cerrada)
                ->latest('cerrada_en')->limit(10)->get() : collect(),
            'preconsultasHoy' => Preconsulta::with('paciente')
                ->where('centro_id', $usuario->centro_id)->whereDate('tomada_en', today())
                ->latest('tomada_en')->get(),
        ]);
    }

    public function paciente(Request $request, Paciente $paciente): View
    {
        $this->authorize('historia.acceder');

        $usuario = $request->user();
        $profesional = ConsultaPolicy::profesional($usuario);
        Auditoria::registrar('ver-historia', $paciente);

        // Del centro: las cerradas de todos y los borradores propios. Enfermería no lee consultas.
        $consultas = $profesional ? Consulta::with(['personal', 'servicio', 'diagnosticos.cie10', 'receta'])
            ->where('paciente_id', $paciente->id)
            ->where('centro_id', $usuario->centro_id)
            ->where(fn (Builder $q) => $q->where('estado', EstadoConsulta::Cerrada)->orWhere('personal_id', $profesional->id))
            ->latest('atendida_en')
            ->paginate(15) : null;

        $menorDeCinco = $paciente->fecha_nacimiento !== null
            && $paciente->fecha_nacimiento->diffInDays(today()) <= ControlesCrecimiento::EDAD_MAXIMA_DIAS;

        return view('historia::paciente', [
            'paciente' => $paciente,
            'esMedico' => $profesional !== null,
            'antecedentes' => Antecedentes::where('paciente_id', $paciente->id)->first(),
            'consultas' => $consultas,
            'borradorDeHoy' => $consultas?->getCollection()->first(fn (Consulta $c) => ! $c->estaCerrada()
                && $c->personal_id === $profesional->id && $c->atendida_en->isToday()),
            'preconsultas' => Preconsulta::with('personal')
                ->where('paciente_id', $paciente->id)->where('centro_id', $usuario->centro_id)
                ->latest('tomada_en')->limit(5)->get(),
            'atencionesEnfermeria' => AtencionEnfermeria::with(['personal', 'procedimientos'])
                ->where('paciente_id', $paciente->id)->where('centro_id', $usuario->centro_id)
                ->latest('atendida_en')->limit(10)->get(),
            'embarazos' => $paciente->sexo === Sexo::Femenino
                ? Embarazo::withCount('controles')->where('paciente_id', $paciente->id)->where('centro_id', $usuario->centro_id)
                    ->latest('fpp')->limit(5)->get()
                : null,
            'crecimiento' => $menorDeCinco
                ? ControlCrecimiento::where('paciente_id', $paciente->id)->where('centro_id', $usuario->centro_id)->latest('fecha')->first()
                : null,
            'menorDeCinco' => $menorDeCinco,
            // Enlaces de otros módulos activos (vacunas, odontograma, referir…).
            'acciones' => app(AccionesPaciente::class)->para($paciente, $usuario, ['modulo' => 'historia']),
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
