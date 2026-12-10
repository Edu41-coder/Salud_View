<x-layouts.app :titulo="$paciente->nombre_completo">
    <x-encabezado :titulo="$paciente->nombre_completo" :subtitulo="'Documento: '.$paciente->documento">
        {{-- Enlaces que aportan los módulos activos (p. ej. la historia clínica). --}}
        @foreach (app(\App\Support\AccionesPaciente::class)->para($paciente, auth()->user()) as $accion)
            <x-boton :href="$accion['url']" variante="secundario">{{ $accion['etiqueta'] }}</x-boton>
        @endforeach
        @can('update', $paciente)
            <x-boton :href="route('pacientes.edit', $paciente)" variante="secundario">Editar datos</x-boton>
        @endcan
    </x-encabezado>

    <dl class="grid max-w-3xl gap-x-6 gap-y-4 rounded-lg border border-slate-200 bg-white p-6 shadow-sm sm:grid-cols-2">
        @foreach ([
            'Documento' => $paciente->documento,
            'Fecha de nacimiento' => $paciente->fecha_nacimiento->format('d/m/Y').' ('.$paciente->edad.' años)',
            'Sexo' => $paciente->sexo->etiqueta(),
            'Idioma preferido' => $paciente->idioma->etiqueta(),
            'Celular' => $paciente->celular ?? '—',
            'Avisos por SMS o WhatsApp' => $paciente->acepta_avisos ? 'Acepta' : 'No',
            'Dirección' => $paciente->direccion ?? '—',
            'Registrado en' => $paciente->centroRegistro?->nombre ?? '—',
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $etiqueta }}</dt>
                <dd class="mt-1 text-slate-800">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>

    <p class="mt-6"><a href="{{ route('pacientes.index') }}" class="text-sm text-teal-700 hover:underline">← Volver a pacientes</a></p>
</x-layouts.app>
