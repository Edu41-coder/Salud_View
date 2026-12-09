<?php

namespace App\Http\Controllers;

use App\Enums\Departamento;
use App\Enums\Idioma;
use App\Enums\Sexo;
use App\Http\Requests\PacienteRequest;
use App\Models\Auditoria;
use App\Models\Paciente;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Registro y búsqueda de pacientes, compartidos entre centros.
 */
class PacienteController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Paciente::class);

        $busqueda = trim((string) $request->query('q'));

        return view('pacientes.index', [
            'busqueda' => $busqueda,
            // Sin búsqueda no se lista a toda la población: solo los últimos registrados.
            'pacientes' => Paciente::buscar($busqueda)
                ->orderBy($busqueda === '' ? 'created_at' : 'apellido_paterno', $busqueda === '' ? 'desc' : 'asc')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Paciente::class);

        // Si se buscó un CI que no existe, se precarga en el formulario.
        $ci = preg_match('/^\d{4,10}$/', (string) $request->query('ci')) ? $request->query('ci') : null;

        return view('pacientes.form', [
            'paciente' => new Paciente(['ci' => $ci, 'idioma' => Idioma::Castellano]),
            'volver' => $this->volver($request),
        ] + $this->opciones());
    }

    public function store(PacienteRequest $request): RedirectResponse
    {
        $this->authorize('create', Paciente::class);

        $paciente = Paciente::create($request->validated() + ['centro_registro_id' => $request->user()->centro_id]);

        // Registro iniciado desde otra pantalla (p. ej. un módulo): se vuelve allí con el paciente.
        if ($volver = $this->volver($request)) {
            return redirect()->to(url($volver).'?'.http_build_query(['paciente' => $paciente->id]))->with('exito', 'Paciente registrado.');
        }

        return redirect()->route('pacientes.show', $paciente)->with('exito', 'Paciente registrado.');
    }

    public function show(Paciente $paciente): View
    {
        $this->authorize('view', $paciente);

        Auditoria::registrar('ver', $paciente);
        $paciente->load('centroRegistro');

        return view('pacientes.show', ['paciente' => $paciente]);
    }

    public function edit(Paciente $paciente): View
    {
        $this->authorize('update', $paciente);

        return view('pacientes.form', ['paciente' => $paciente] + $this->opciones());
    }

    public function update(PacienteRequest $request, Paciente $paciente): RedirectResponse
    {
        $this->authorize('update', $paciente);

        $paciente->update($request->validated());

        return redirect()->route('pacientes.show', $paciente)->with('exito', 'Datos del paciente actualizados.');
    }

    private function opciones(): array
    {
        return [
            'departamentos' => Departamento::opciones(),
            'sexos' => Sexo::opciones(),
            'idiomas' => Idioma::opciones(),
        ];
    }

    /**
     * Ruta interna a la que volver después de registrar. Solo se aceptan rutas relativas
     * de esta aplicación ("/citas/ventanilla"), nunca direcciones externas.
     */
    private function volver(Request $request): ?string
    {
        $volver = (string) $request->input('volver');

        return preg_match('#^/[A-Za-z0-9/_-]*$#', $volver) && ! str_starts_with($volver, '//') ? $volver : null;
    }
}
