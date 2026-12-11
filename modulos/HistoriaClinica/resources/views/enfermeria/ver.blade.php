<x-layouts.app :titulo="'Atención de enfermería · '.$atencion->paciente->nombre_completo">
    <x-encabezado :titulo="$atencion->paciente->nombre_completo"
                  :subtitulo="'Atención de enfermería del '.$atencion->atendida_en->format('d/m/Y H:i').' · '.$atencion->personal->nombre_completo.($atencion->primera_vez ? ' · primera del año' : '')">
        @if ($corregible)
            <x-boton :href="route('historia.enfermeria.edit', $atencion)" variante="secundario">Corregir</x-boton>
        @endif
        <x-boton :href="route('historia.paciente', $atencion->paciente)" variante="secundario">Ver historia</x-boton>
    </x-encabezado>

    <div class="max-w-4xl space-y-6">
        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-2 font-semibold text-slate-800">Procedimientos</h2>
            <ul class="list-inside list-disc text-sm text-slate-700">
                @foreach ($atencion->procedimientos as $p)
                    <li>{{ $p->tipo->etiqueta() }}</li>
                @endforeach
            </ul>
            @if (filled($atencion->motivo))
                <h3 class="mb-1 mt-4 text-sm font-semibold text-slate-700">Motivo</h3>
                <p class="whitespace-pre-line text-sm text-slate-700">{{ $atencion->motivo }}</p>
            @endif
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 font-semibold text-slate-800">Signos vitales</h2>
            @include('historia::partes.signos', ['consulta' => $atencion])
        </section>

        @if ($atencion->medicamentos->isNotEmpty())
            <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-2 font-semibold text-slate-800">Medicamentos aplicados</h2>
                <ul class="list-inside list-disc text-sm text-slate-700">
                    @foreach ($atencion->medicamentos as $m)
                        <li>{{ $m->medicamento }}{{ $m->cantidad ? ' × '.$m->cantidad : '' }}{{ filled($m->indicaciones) ? ' · '.$m->indicaciones : '' }}</li>
                    @endforeach
                </ul>
                <p class="mt-2 text-xs text-slate-500">{{ $atencion->receta_emitida_en ? 'Pedidos a la farmacia del centro el '.$atencion->receta_emitida_en->format('d/m/Y H:i').'.' : 'No se pidieron a la farmacia.' }}</p>
            </section>
        @endif

        @if (filled($atencion->observaciones))
            <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-1 font-semibold text-slate-800">Observaciones</h2>
                <p class="whitespace-pre-line text-sm text-slate-700">{{ $atencion->observaciones }}</p>
            </section>
        @endif

        @if ($atencion->aclaraciones->isNotEmpty() || $aclarable)
            <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 font-semibold text-slate-800">Aclaraciones</h2>
                @foreach ($atencion->aclaraciones as $aclaracion)
                    <div class="mb-3 border-l-4 border-slate-200 pl-3">
                        <p class="whitespace-pre-line text-slate-800">{{ $aclaracion->texto }}</p>
                        <p class="text-xs text-slate-500">{{ $aclaracion->created_at->format('d/m/Y H:i') }} · {{ $aclaracion->personal->nombre_completo }}</p>
                    </div>
                @endforeach

                @if ($aclarable)
                    <form method="POST" action="{{ route('historia.enfermeria.aclarar', $atencion) }}" class="mt-4 space-y-2">
                        @csrf
                        <label for="campo-texto" class="block text-sm font-medium text-slate-700">Agregar una aclaración</label>
                        <textarea id="campo-texto" name="texto" rows="3" required class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500">{{ old('texto') }}</textarea>
                        @error('texto') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        <p class="text-xs text-slate-500">Lo ya escrito no cambia: la aclaración queda debajo, con la fecha y tu nombre.</p>
                        <x-boton>Agregar aclaración</x-boton>
                    </form>
                @endif
            </section>
        @endif
    </div>
</x-layouts.app>
