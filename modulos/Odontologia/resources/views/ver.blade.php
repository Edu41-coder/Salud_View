<x-layouts.app :titulo="'Atención odontológica · '.$atencion->paciente->nombre_completo">
    <x-encabezado :titulo="$atencion->paciente->nombre_completo"
                  :subtitulo="'Atención odontológica del '.$atencion->fecha->format('d/m/Y H:i').' · '.$atencion->personal->nombre_completo.($atencion->primera_vez ? ' · primera del año' : '')">
        @if ($editable)
            <x-boton :href="route('odontologia.atenciones.edit', $atencion)" variante="secundario">Corregir</x-boton>
        @endif
        <x-boton :href="route('odontologia.paciente', $atencion->paciente)" variante="secundario">Ver historial</x-boton>
    </x-encabezado>

    <div class="space-y-6">
        @if (filled($atencion->motivo))
            <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm"><h2 class="mb-1 font-semibold text-slate-800">Motivo</h2><p class="text-sm text-slate-700">{{ $atencion->motivo }}</p></section>
        @endif
        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 font-semibold text-slate-800">Odontograma</h2>
            @include('odontologia::partes.odontograma', ['marcas' => $marcas, 'editable' => false])
            <div class="mt-4">@include('odontologia::partes.indices', ['atencion' => $atencion])</div>
        </section>
        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-2 font-semibold text-slate-800">Procedimientos</h2>
            <ul class="list-inside list-disc text-sm text-slate-700">
                @forelse ($atencion->procedimientos as $p)
                    <li>{{ $p->tipo->etiqueta() }}{{ $p->pieza ? ' · pieza '.$p->pieza : '' }}</li>
                @empty
                    <li class="list-none text-slate-500">Ninguno.</li>
                @endforelse
            </ul>
        </section>
        @if (filled($atencion->observaciones))
            <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm"><h2 class="mb-1 font-semibold text-slate-800">Observaciones y plan</h2><p class="whitespace-pre-line text-sm text-slate-700">{{ $atencion->observaciones }}</p></section>
        @endif
    </div>
</x-layouts.app>
