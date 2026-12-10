<?php

namespace Modulos\Odontologia\Http\Controllers;

use App\Enums\Profesion;
use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Paciente;
use App\Models\Personal;
use App\Support\PersonalDeSalud;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modulos\Odontologia\Enums\Procedimiento;
use Modulos\Odontologia\Http\Requests\AtencionRequest;
use Modulos\Odontologia\Models\Atencion;
use Modulos\Odontologia\Models\ProcedimientoDental;
use Modulos\Odontologia\Services\RegistroOdontologico;

/**
 * Atención odontológica: búsqueda, historial del paciente, odontograma nuevo, ver y
 * corregir (el mismo día, su autor).
 */
class OdontologiaController extends Controller
{
    public function __construct(private readonly RegistroOdontologico $registro) {}

    public function inicio(Request $request): View
    {
        $busqueda = trim((string) $request->query('q'));

        return view('odontologia::inicio', [
            'busqueda' => $busqueda,
            'pacientes' => $busqueda === '' ? collect() : Paciente::buscar($busqueda)->orderBy('apellido_paterno')->orderBy('nombres')->limit(25)->get(),
            'recientes' => Atencion::with(['paciente', 'personal'])->where('centro_id', $request->user()->centro_id)->latest('fecha')->limit(15)->get(),
        ]);
    }

    public function paciente(Request $request, Paciente $paciente): View
    {
        Auditoria::registrar('ver-odontologia', $paciente);
        $atenciones = Atencion::with(['personal', 'procedimientos'])
            ->where('paciente_id', $paciente->id)->where('centro_id', $request->user()->centro_id)
            ->latest('fecha')->get();

        return view('odontologia::paciente', [
            'paciente' => $paciente,
            'atenciones' => $atenciones,
            'marcas' => $atenciones->isEmpty() ? [] : RegistroOdontologico::marcas($atenciones->first()),
            'puedeRegistrar' => self::odontologo($request) !== null,
        ]);
    }

    public function create(Request $request, Paciente $paciente): View
    {
        abort_unless(self::odontologo($request), 403);

        return view('odontologia::formulario', [
            'paciente' => $paciente,
            'atencion' => null,
            'marcas' => old('hallazgos') ? json_decode(old('hallazgos'), true) : $this->registro->ultimoOdontograma($paciente->id, $request->user()->centro_id),
            'procedimientos' => old('procedimientos', []),
            'tipos' => Procedimiento::opciones(),
        ]);
    }

    public function store(AtencionRequest $request, Paciente $paciente): RedirectResponse
    {
        $personal = self::odontologo($request);
        abort_unless($personal, 403);

        $atencion = $this->registro->registrar($paciente, $personal, $request->validated());

        return redirect()->route('odontologia.atenciones.show', $atencion)->with('exito', 'Atención registrada.');
    }

    public function show(Request $request, Atencion $atencion): View
    {
        $this->delCentro($request, $atencion);
        Auditoria::registrar('ver', $atencion);
        $atencion->load(['paciente', 'personal', 'procedimientos']);

        return view('odontologia::ver', [
            'atencion' => $atencion,
            'marcas' => RegistroOdontologico::marcas($atencion),
            'editable' => $atencion->editablePor(self::odontologo($request)),
        ]);
    }

    public function edit(Request $request, Atencion $atencion): View
    {
        $this->delCentro($request, $atencion);
        abort_unless($atencion->editablePor(self::odontologo($request)), 403);
        $atencion->load(['paciente', 'procedimientos']);

        return view('odontologia::formulario', [
            'paciente' => $atencion->paciente,
            'atencion' => $atencion,
            'marcas' => old('hallazgos') ? json_decode(old('hallazgos'), true) : RegistroOdontologico::marcas($atencion),
            'procedimientos' => old('procedimientos', $atencion->procedimientos->map(fn (ProcedimientoDental $p) => ['tipo' => $p->tipo->value, 'pieza' => $p->pieza])->all()),
            'tipos' => Procedimiento::opciones(),
        ]);
    }

    public function update(AtencionRequest $request, Atencion $atencion): RedirectResponse
    {
        $this->delCentro($request, $atencion);
        $personal = self::odontologo($request);
        abort_unless($atencion->editablePor($personal), 403);

        $this->registro->actualizar($atencion, $personal, $request->validated());

        return redirect()->route('odontologia.atenciones.show', $atencion)->with('exito', 'Atención corregida.');
    }

    /** Ficha del odontólogo (personal de salud del centro con profesión odontología), o null. */
    public static function odontologo(Request $request): ?Personal
    {
        $personal = PersonalDeSalud::de($request->user());

        return $personal?->profesion === Profesion::Odontologia ? $personal : null;
    }

    private function delCentro(Request $request, Atencion $atencion): void
    {
        abort_unless($atencion->centro_id === $request->user()->centro_id, 403);
    }
}
