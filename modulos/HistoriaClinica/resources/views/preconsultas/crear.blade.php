<x-layouts.app :titulo="'Preconsulta · '.$paciente->nombre_completo">
    <x-encabezado titulo="Preconsulta" :subtitulo="$paciente->nombre_completo.' · '.$paciente->documento.' · '.$paciente->edad.' años · '.$paciente->sexo->etiqueta()" />

    <p class="mb-4 max-w-3xl text-sm text-slate-600">Los signos que registres pasan solos a la consulta que el médico abra hoy para este paciente.</p>

    <x-formulario :accion="route('historia.preconsultas.store', $paciente)" :cancelar="$volver ?? route('historia.paciente', $paciente)">
        @if ($volver)
            <input type="hidden" name="volver" value="{{ $volver }}">
        @endif
        @include('historia::partes.campos-signos', ['valores' => null])

        <div>
            <label for="campo-nota" class="block text-sm font-medium text-slate-700">Nota para el médico</label>
            <textarea id="campo-nota" name="nota" rows="3" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500">{{ old('nota') }}</textarea>
            <p class="mt-1 text-xs text-slate-500">Lo que refiere el paciente al llegar (opcional). Se guarda cifrado.</p>
            @error('nota') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </x-formulario>
</x-layouts.app>
