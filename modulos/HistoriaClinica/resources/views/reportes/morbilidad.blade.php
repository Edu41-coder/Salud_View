@use('App\Enums\GrupoEtario')
<x-layouts.app titulo="Morbilidad">
    <x-encabezado titulo="Morbilidad (CIE-10)" :subtitulo="'Diagnósticos de las consultas cerradas del '.$periodo->etiqueta().'. '.($todos ? 'Principales y secundarios.' : 'Solo el diagnóstico principal de cada consulta.')" />
    @include('historia::reportes.partes.pestanas')

    <x-periodo :periodo="$periodo" :accion="route('historia.reportes.morbilidad')" :parametros="$todos ? ['todos' => 1] : []" />

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 text-sm text-slate-600">
        <p>{{ $totalCasos }} casos en {{ $totalCausas }} diagnósticos.
            @if ($totalCausas > count($causas)) En pantalla, los {{ count($causas) }} más frecuentes; el CSV trae todos. @endif</p>
        <a href="{{ route('historia.reportes.morbilidad', array_filter(['desde' => $periodo->desde->toDateString(), 'hasta' => $periodo->hasta->toDateString(), 'todos' => $todos ? null : 1])) }}"
           class="font-medium text-teal-700 hover:underline">{{ $todos ? 'Solo el diagnóstico principal' : 'Incluir diagnósticos secundarios' }}</a>
    </div>

    <x-tabla :columnas="['#', 'CIE-10', 'Diagnóstico', ...array_map(fn ($g) => $g->etiqueta(), GrupoEtario::cases()), 'F', 'M', 'Total']">
        @forelse ($causas as $i => $causa)
            <tr>
                <td class="px-4 py-2 text-slate-500">{{ $i + 1 }}</td>
                <td class="px-4 py-2 font-mono">{{ $causa['codigo'] }}</td>
                <td class="px-4 py-2">{{ $causa['descripcion'] }}</td>
                @foreach (GrupoEtario::cases() as $grupo)
                    @php($n = array_sum($causa['matriz'][$grupo->value]))
                    <td class="px-2 py-2 text-center tabular-nums {{ $n ? '' : 'text-slate-300' }}">{{ $n }}</td>
                @endforeach
                <td class="px-2 py-2 tabular-nums">{{ $causa['F'] }}</td>
                <td class="px-2 py-2 tabular-nums">{{ $causa['M'] }}</td>
                <td class="px-4 py-2 font-semibold tabular-nums">{{ $causa['total'] }}</td>
            </tr>
        @empty
            <tr><td colspan="16" class="px-4 py-3 text-slate-500">Sin consultas cerradas en el periodo.</td></tr>
        @endforelse
    </x-tabla>
    <p class="mt-2 text-xs text-slate-500">Por grupo de edad, ambos sexos. El detalle por sexo y grupo está en el CSV.</p>
</x-layouts.app>
