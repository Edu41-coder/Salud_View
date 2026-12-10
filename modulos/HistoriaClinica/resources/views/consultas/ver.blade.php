<x-layouts.app :titulo="'Consulta · '.$consulta->paciente->nombre_completo">
    <x-encabezado :titulo="$consulta->paciente->nombre_completo"
                  :subtitulo="'Consulta del '.$consulta->atendida_en->format('d/m/Y H:i').' · '.($consulta->servicio?->nombre ?? 'Consulta').' · '.($consulta->primera_vez ? 'primera del año' : 'repetida')">
        @if ($consulta->receta?->items->isNotEmpty())
            <x-boton :href="route('historia.consultas.receta', $consulta)" variante="secundario" target="_blank">Imprimir receta</x-boton>
        @endif
        <x-boton :href="route('historia.paciente', $consulta->paciente)" variante="secundario">Ver historia</x-boton>
    </x-encabezado>

    @if (filled($antecedentes?->alergias))
        <p class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <span class="font-semibold">Alergias:</span> {{ $antecedentes->alergias }}
        </p>
    @endif

    <div class="max-w-4xl space-y-6">
        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 font-semibold text-slate-800">Signos vitales</h2>
            @include('historia::partes.signos')
        </section>

        <section class="space-y-4 rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            @foreach (['motivo' => 'Motivo de consulta', 'enfermedad_actual' => 'Enfermedad actual', 'examen_fisico' => 'Examen físico'] as $campo => $etiqueta)
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $etiqueta }}</h3>
                    <p class="mt-1 whitespace-pre-line text-slate-800">{{ $consulta->{$campo} ?: '—' }}</p>
                </div>
            @endforeach

            <div>
                <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Diagnósticos</h3>
                <ul class="mt-1 space-y-1">
                    @foreach ($consulta->diagnosticos as $diagnostico)
                        <li class="text-slate-800">
                            <span class="font-mono font-semibold">{{ $diagnostico->cie10_codigo }}</span> {{ $diagnostico->cie10->descripcion }}
                            <span class="text-sm text-slate-500">· {{ strtolower($diagnostico->tipo->etiqueta()) }}@if ($diagnostico->principal) · principal @endif</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Plan y tratamiento</h3>
                <p class="mt-1 whitespace-pre-line text-slate-800">{{ $consulta->plan ?: '—' }}</p>
            </div>

            @if ($consulta->receta?->items->isNotEmpty())
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Receta</h3>
                    <ol class="mt-1 list-decimal space-y-1 pl-5 text-slate-800">
                        @foreach ($consulta->receta->items as $item)
                            <li>{{ $item->medicamento }}@if ($item->cantidad) — {{ $item->cantidad }} @endif
                                @if ($item->indicaciones)<span class="text-slate-600">· {{ $item->indicaciones }}</span>@endif</li>
                        @endforeach
                    </ol>
                </div>
            @endif

            <p class="border-t border-slate-100 pt-3 text-sm text-slate-500">
                Cerrada el {{ $consulta->cerrada_en->format('d/m/Y H:i') }} por {{ $consulta->personal->nombre_completo }}
                @if ($consulta->personal->matricula_profesional) (matrícula {{ $consulta->personal->matricula_profesional }}) @endif
            </p>
        </section>

        @if ($consulta->aclaraciones->isNotEmpty() || Gate::allows('aclarar', $consulta))
            <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 font-semibold text-slate-800">Aclaraciones</h2>
                @foreach ($consulta->aclaraciones as $aclaracion)
                    <div class="mb-3 border-l-4 border-slate-200 pl-3">
                        <p class="whitespace-pre-line text-slate-800">{{ $aclaracion->texto }}</p>
                        <p class="text-xs text-slate-500">{{ $aclaracion->created_at->format('d/m/Y H:i') }} · {{ $aclaracion->personal->nombre_completo }}</p>
                    </div>
                @endforeach

                @can('aclarar', $consulta)
                    <form method="POST" action="{{ route('historia.consultas.aclarar', $consulta) }}" class="mt-4 space-y-2">
                        @csrf
                        <label for="campo-texto" class="block text-sm font-medium text-slate-700">Agregar una aclaración</label>
                        <textarea id="campo-texto" name="texto" rows="3" required class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500">{{ old('texto') }}</textarea>
                        @error('texto') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        <p class="text-xs text-slate-500">Lo ya escrito no cambia: la aclaración queda debajo, con la fecha y tu nombre.</p>
                        <x-boton>Agregar aclaración</x-boton>
                    </form>
                @endcan
            </section>
        @endif
    </div>
</x-layouts.app>
