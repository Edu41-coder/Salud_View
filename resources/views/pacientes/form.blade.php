@php($editando = $paciente->exists)
<x-layouts.app :titulo="$editando ? 'Editar paciente' : 'Registrar paciente'">
    <x-encabezado :titulo="$editando ? 'Editar paciente' : 'Registrar paciente'" />

    <x-formulario :accion="$editando ? route('pacientes.update', $paciente) : route('pacientes.store')"
                  :metodo="$editando ? 'PUT' : 'POST'" :cancelar="$editando ? route('pacientes.show', $paciente) : (isset($volver) && $volver ? url($volver) : route('pacientes.index'))">
        @if (! $editando && ! empty($volver))
            <input type="hidden" name="volver" value="{{ $volver }}">
        @endif
        <div x-data="{ sinDocumento: {{ old('sin_documento', $paciente->sin_documento) ? 'true' : 'false' }} }" class="space-y-5">
            <div>
                <input type="hidden" name="sin_documento" value="0">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="sin_documento" value="1" x-model="sinDocumento"
                           class="h-4 w-4 rounded border-slate-300 text-teal-600">
                    No tiene carnet de identidad (se le asigna un código SD-…)
                </label>
            </div>

            <div x-show="!sinDocumento" class="grid gap-4 sm:grid-cols-3">
                <x-campo nombre="ci" etiqueta="CI" :valor="$paciente->ci" inputmode="numeric" placeholder="7845123" />
                <x-campo nombre="ci_complemento" etiqueta="Complemento" :valor="$paciente->ci_complemento" maxlength="2" class="uppercase" ayuda="Opcional. Ej.: 1B" />
                <x-seleccion nombre="ci_expedido" etiqueta="Expedido en" :opciones="$departamentos" :valor="$paciente->ci_expedido" vacio="Elegir…" />
            </div>
        </div>

        <x-campo nombre="nombres" etiqueta="Nombres" :valor="$paciente->nombres" required />
        <div class="grid gap-4 sm:grid-cols-2">
            <x-campo nombre="apellido_paterno" etiqueta="Apellido paterno" :valor="$paciente->apellido_paterno" />
            <x-campo nombre="apellido_materno" etiqueta="Apellido materno" :valor="$paciente->apellido_materno" />
        </div>
        <div class="grid gap-4 sm:grid-cols-3">
            <x-campo nombre="fecha_nacimiento" etiqueta="Fecha de nacimiento" tipo="date"
                     :valor="$paciente->fecha_nacimiento?->format('Y-m-d')" :max="now()->format('Y-m-d')" required />
            <x-seleccion nombre="sexo" etiqueta="Sexo" :opciones="$sexos" :valor="$paciente->sexo" vacio="Elegir…" required />
            <x-seleccion nombre="idioma" etiqueta="Idioma preferido" :opciones="$idiomas" :valor="$paciente->idioma" required />
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-campo nombre="celular" etiqueta="Celular" :valor="$paciente->celular" inputmode="numeric" placeholder="71234567" />
            <x-campo nombre="direccion" etiqueta="Dirección" :valor="$paciente->direccion" />
        </div>
        <x-casilla nombre="acepta_avisos" etiqueta="Acepta recibir avisos de sus fichas y vacunas por SMS o WhatsApp (pregúntale; necesita celular)" :marcado="$paciente->acepta_avisos" />
    </x-formulario>
</x-layouts.app>
