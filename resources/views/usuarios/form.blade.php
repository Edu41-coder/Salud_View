@php
    $editando = $cuenta->exists;
    $rolesActuales = old('roles', $editando ? $cuenta->roles->pluck('name')->all() : []);
@endphp
<x-layouts.app :titulo="$editando ? 'Editar cuenta' : 'Nueva cuenta'">
    <x-encabezado :titulo="$editando ? 'Editar cuenta '.$cuenta->usuario : 'Nueva cuenta'" />

    <x-formulario :accion="$editando ? route('usuarios.update', $cuenta) : route('usuarios.store')"
                  :metodo="$editando ? 'PUT' : 'POST'" :cancelar="route('usuarios.index')">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-campo nombre="name" etiqueta="Nombre completo" :valor="$cuenta->name" required />
            <x-campo nombre="usuario" etiqueta="Usuario" :valor="$cuenta->usuario" autocomplete="off"
                     ayuda="Minúsculas, sin espacios. Ej.: jmamani" required />
        </div>
        <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" :valor="$cuenta->email" ayuda="Opcional." />

        <div class="grid gap-4 sm:grid-cols-2">
            <x-campo nombre="password" etiqueta="Contraseña" tipo="password" autocomplete="new-password"
                     :ayuda="$editando ? 'Déjala vacía para no cambiarla.' : 'Mínimo 8 caracteres, con letras y números.'" />
            <x-campo nombre="password_confirmation" etiqueta="Repetir contraseña" tipo="password" autocomplete="new-password" />
        </div>

        <fieldset>
            <legend class="text-sm font-medium text-slate-700">Roles</legend>
            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                @foreach ($roles as $valor => $etiqueta)
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="roles[]" value="{{ $valor }}" @checked(in_array($valor, $rolesActuales, true))
                               class="h-4 w-4 rounded border-slate-300 text-teal-600">
                        {{ $etiqueta }}
                    </label>
                @endforeach
            </div>
            @error('roles') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            @error('roles.*') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </fieldset>

        @if ($centros !== [])
            <x-seleccion nombre="centro_id" etiqueta="Centro" :opciones="$centros" :valor="$cuenta->centro_id"
                         vacio="Ninguno (administrador central o responsable municipal)" />

            <fieldset class="rounded-md border border-slate-200 p-4">
                <legend class="px-1 text-sm font-medium text-slate-700">Ámbito del responsable municipal</legend>
                <p class="mb-3 text-xs text-slate-500">Solo para el rol «Responsable municipal de salud»: verá las cifras consolidadas de los centros de ese municipio.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-seleccion nombre="ambito_departamento" etiqueta="Departamento" :opciones="$departamentos" :valor="$cuenta->ambito_departamento" vacio="—" />
                    <x-campo nombre="ambito_municipio" etiqueta="Municipio" :valor="$cuenta->ambito_municipio" list="municipios-centros"
                             ayuda="Escríbelo igual que en la ficha de los centros." />
                </div>
                <datalist id="municipios-centros">
                    @foreach ($municipios as $municipio)
                        <option value="{{ $municipio }}">
                    @endforeach
                </datalist>
            </fieldset>
        @endif

        @if ($profesionales !== [] || $editando)
            <x-seleccion nombre="personal_id" etiqueta="Profesional vinculado" :opciones="$profesionales"
                         :valor="$cuenta->personal?->id" vacio="Ninguno" />
        @endif

        <x-casilla nombre="activo" etiqueta="Cuenta activa" :marcado="$cuenta->activo" />
    </x-formulario>
</x-layouts.app>
