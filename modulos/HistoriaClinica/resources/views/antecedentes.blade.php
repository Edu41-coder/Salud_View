<x-layouts.app :titulo="'Antecedentes · '.$paciente->nombre_completo">
    <x-encabezado titulo="Antecedentes" :subtitulo="$paciente->nombre_completo.' · '.$paciente->documento" />

    <x-formulario :accion="route('historia.antecedentes.update', $paciente)" metodo="PUT" :cancelar="route('historia.paciente', $paciente)">
        @foreach ([
            'alergias' => ['Alergias', 'Medicamentos, alimentos u otros, y qué reacción produjeron. Se muestran en rojo en cada consulta.', 2],
            'personales' => ['Antecedentes personales', 'Enfermedades crónicas, cirugías, hospitalizaciones, medicación habitual.', 4],
            'familiares' => ['Antecedentes familiares', 'Diabetes, hipertensión, cáncer, tuberculosis u otros en la familia.', 3],
        ] as $campo => [$etiqueta, $ayuda, $filas])
            <div>
                <label for="campo-{{ $campo }}" class="block text-sm font-medium text-slate-700">{{ $etiqueta }}</label>
                <textarea id="campo-{{ $campo }}" name="{{ $campo }}" rows="{{ $filas }}"
                          class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500">{{ old($campo, $antecedentes->{$campo}) }}</textarea>
                <p class="mt-1 text-xs text-slate-500">{{ $ayuda }}</p>
                @error($campo) <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        @endforeach
    </x-formulario>
</x-layouts.app>
