<?php

namespace App\Http\Controllers;

use App\Enums\Departamento;
use App\Enums\Rol;
use App\Http\Requests\UsuarioRequest;
use App\Models\Centro;
use App\Models\Personal;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Cuentas de acceso. El administrador central ve todas; el de un centro, las suyas.
 */
class UsuarioController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $actor = $request->user();

        return view('usuarios.index', [
            'usuarios' => User::with(['roles', 'centro'])
                ->when(! $actor->esAdminCentral(), fn ($q) => $q->where('centro_id', $actor->centro_id))
                ->orderBy('name')
                ->paginate(25),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', User::class);

        return view('usuarios.form', ['cuenta' => new User(['activo' => true])] + $this->opciones($request->user()));
    }

    public function store(UsuarioRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $cuenta = DB::transaction(function () use ($request) {
            $cuenta = User::create($this->datosCuenta($request));
            $this->guardarRolesYPersonal($cuenta, $request);

            return $cuenta;
        });

        return redirect()->route('usuarios.index')->with('exito', "Cuenta {$cuenta->usuario} creada.");
    }

    public function edit(Request $request, User $usuario): View
    {
        $this->authorize('update', $usuario);

        $usuario->load(['roles', 'personal']);

        return view('usuarios.form', ['cuenta' => $usuario] + $this->opciones($request->user(), $usuario));
    }

    public function update(UsuarioRequest $request, User $usuario): RedirectResponse
    {
        $this->authorize('update', $usuario);

        if ($usuario->is($request->user()) && ! $request->boolean('activo')) {
            return back()->withErrors(['activo' => 'No puedes desactivar tu propia cuenta.'])->withInput();
        }

        DB::transaction(function () use ($request, $usuario) {
            $usuario->update($this->datosCuenta($request));
            $this->guardarRolesYPersonal($usuario, $request);
        });

        return redirect()->route('usuarios.index')->with('exito', "Cuenta {$usuario->usuario} actualizada.");
    }

    private function datosCuenta(UsuarioRequest $request): array
    {
        $datos = $request->safe()->only(['name', 'usuario', 'email', 'centro_id', 'activo']);
        $roles = $request->input('roles');

        // El administrador central y el responsable municipal no pertenecen a ningún centro.
        if (count($roles) === 1 && in_array(Rol::tryFrom($roles[0]), Rol::sinCentro(), true)) {
            $datos['centro_id'] = null;
        }

        // Solo el responsable municipal tiene un ámbito (su municipio).
        $municipal = $roles === [Rol::Municipio->value];
        $datos['ambito_departamento'] = $municipal ? $request->validated('ambito_departamento') : null;
        $datos['ambito_municipio'] = $municipal ? $request->validated('ambito_municipio') : null;

        if ($request->filled('password')) {
            $datos['password'] = $request->validated('password');
        }

        return $datos;
    }

    private function guardarRolesYPersonal(User $cuenta, UsuarioRequest $request): void
    {
        $cuenta->syncRoles($request->validated('roles'));

        // Uno por uno (no update masivo) para que quede en la auditoría y se sincronice.
        Personal::where('user_id', $cuenta->id)->get()->each->update(['user_id' => null]);
        if ($request->filled('personal_id')) {
            Personal::findOrFail($request->validated('personal_id'))->update(['user_id' => $cuenta->id]);
        }
    }

    private function opciones(User $actor, ?User $cuenta = null): array
    {
        $roles = $actor->esAdminCentral() ? Rol::cases() : Rol::asignablesPorCentro();
        $centroId = $actor->esAdminCentral() ? $cuenta?->centro_id : $actor->centro_id;

        return [
            'roles' => collect($roles)->mapWithKeys(fn (Rol $r) => [$r->value => $r->etiqueta()])->all(),
            'departamentos' => Departamento::opciones(),
            'municipios' => $actor->esAdminCentral() ? Centro::distinct()->orderBy('municipio')->pluck('municipio')->all() : [],
            'centros' => $actor->esAdminCentral() ? Centro::orderBy('codigo')->get()->mapWithKeys(
                fn (Centro $c) => [$c->id => "{$c->codigo} · {$c->nombre}"]
            )->all() : [],
            // Profesionales del centro sin cuenta (o con esta misma cuenta).
            'profesionales' => $centroId ? Personal::where('centro_id', $centroId)
                ->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $cuenta?->id ?? 0))
                ->orderBy('apellidos')->get()
                ->mapWithKeys(fn (Personal $p) => [$p->id => "{$p->apellidos}, {$p->nombres}"])
                ->all() : [],
        ];
    }
}
