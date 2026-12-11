<?php

namespace Modulos\HistoriaClinica\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Paciente;
use App\Models\Personal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modulos\HistoriaClinica\Enums\ProcedimientoEnfermeria;
use Modulos\HistoriaClinica\Http\Requests\AclaracionRequest;
use Modulos\HistoriaClinica\Http\Requests\AtencionEnfermeriaRequest;
use Modulos\HistoriaClinica\Models\AtencionEnfermeria;
use Modulos\HistoriaClinica\Policies\ConsultaPolicy;
use Modulos\HistoriaClinica\Services\AtencionesEnfermeria;

/**
 * Atención de enfermería (Etapa 18): registrar, ver, corregir el mismo día y aclarar.
 * La registra y la ve el personal de salud del centro (enfermería y médicos).
 */
class AtencionEnfermeriaController extends Controller
{
    public function __construct(private readonly AtencionesEnfermeria $atenciones) {}

    public function create(Paciente $paciente): View
    {
        $this->authorize('historia.acceder');

        return view('historia::enfermeria.formulario', [
            'paciente' => $paciente,
            'atencion' => null,
            'marcados' => old('procedimientos', []),
            'procedimientos' => ProcedimientoEnfermeria::opciones(),
        ]);
    }

    public function store(AtencionEnfermeriaRequest $request, Paciente $paciente): RedirectResponse
    {
        $this->authorize('historia.acceder');

        $atencion = $this->atenciones->registrar($paciente, $this->personal($request), $request->validated());

        return redirect()->route('historia.enfermeria.show', $atencion)->with('exito', $atencion->receta_emitida_en
            ? 'Atención registrada. Los medicamentos se pidieron a la farmacia.'
            : 'Atención registrada.');
    }

    public function show(Request $request, AtencionEnfermeria $atencion): View
    {
        $this->delCentro($request, $atencion);
        Auditoria::registrar('ver', $atencion);
        $atencion->load(['paciente', 'personal', 'procedimientos', 'medicamentos', 'aclaraciones.personal']);
        $personal = $this->personal($request);

        return view('historia::enfermeria.ver', [
            'atencion' => $atencion,
            'corregible' => ! $atencion->estaCerrada() && $atencion->esDe($personal),
            'aclarable' => $atencion->estaCerrada() && $atencion->esDe($personal),
        ]);
    }

    public function edit(Request $request, AtencionEnfermeria $atencion): View
    {
        $this->delCentro($request, $atencion);
        abort_unless(! $atencion->estaCerrada() && $atencion->esDe($this->personal($request)), 403);
        $atencion->load(['paciente', 'procedimientos', 'medicamentos']);

        return view('historia::enfermeria.formulario', [
            'paciente' => $atencion->paciente,
            'atencion' => $atencion,
            'marcados' => old('procedimientos', array_map(fn (ProcedimientoEnfermeria $p) => $p->value, $atencion->tipos())),
            'procedimientos' => ProcedimientoEnfermeria::opciones(),
        ]);
    }

    public function update(AtencionEnfermeriaRequest $request, AtencionEnfermeria $atencion): RedirectResponse
    {
        $this->delCentro($request, $atencion);

        $this->atenciones->corregir($atencion, $this->personal($request), $request->validated());

        return redirect()->route('historia.enfermeria.show', $atencion)->with('exito', 'Atención corregida.');
    }

    public function aclarar(AclaracionRequest $request, AtencionEnfermeria $atencion): RedirectResponse
    {
        $this->delCentro($request, $atencion);
        abort_unless($atencion->estaCerrada(), 403);

        $this->atenciones->aclarar($atencion, $this->personal($request), $request->validated('texto'));

        return redirect()->route('historia.enfermeria.show', $atencion)->with('exito', 'Aclaración agregada.');
    }

    private function personal(Request $request): Personal
    {
        $personal = ConsultaPolicy::personalDeSalud($request->user());
        abort_unless($personal, 403);

        return $personal;
    }

    private function delCentro(Request $request, AtencionEnfermeria $atencion): void
    {
        $this->authorize('historia.acceder');
        abort_unless($atencion->centro_id === $request->user()->centro_id, 403);
    }
}
