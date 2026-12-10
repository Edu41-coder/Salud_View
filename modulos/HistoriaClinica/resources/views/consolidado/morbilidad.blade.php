@use('App\Enums\GrupoEtario')
<x-consolidado :contexto="$contexto" :faltan="$faltan" :centros="$centros">
    @php
        $causas = collect($total['causas'] ?? [])->sortByDesc('total');
        $principales = $causas->take((int) config('historia.morbilidad_en_pantalla', 20));
    @endphp
    <p class="mb-3 text-sm text-slate-600">{{ $causas->sum('total') }} casos en {{ $causas->count() }} diagnósticos (diagnóstico principal de cada consulta).
        @if ($causas->count() > $principales->count()) En pantalla, los {{ $principales->count() }} más frecuentes. @endif</p>

    <x-tabla :columnas="['#', 'CIE-10', 'Diagnóstico', ...array_map(fn ($g) => $g->etiqueta(), GrupoEtario::cases()), 'F', 'M', 'Total']">
        @forelse ($principales as $codigo => $causa)
            <tr>
                <td class="px-4 py-2 text-slate-500">{{ $loop->iteration }}</td>
                <td class="px-4 py-2 font-mono">{{ $codigo }}</td>
                <td class="px-4 py-2">{{ $causa['descripcion'] }}</td>
                @foreach (GrupoEtario::cases() as $grupo)
                    @php($n = array_sum($causa['matriz'][$grupo->value] ?? []))
                    <td class="px-2 py-2 text-center tabular-nums {{ $n ? '' : 'text-slate-300' }}">{{ $n }}</td>
                @endforeach
                <td class="px-2 py-2 tabular-nums">{{ $causa['F'] }}</td>
                <td class="px-2 py-2 tabular-nums">{{ $causa['M'] }}</td>
                <td class="px-4 py-2 font-semibold tabular-nums">{{ $causa['total'] }}</td>
            </tr>
        @empty
            <tr><td colspan="16" class="px-4 py-3 text-slate-500">Sin consultas en el periodo.</td></tr>
        @endforelse
    </x-tabla>

    @if ($principales->isNotEmpty())
        @php($cinco = $principales->take(5))
        <h2 class="mb-2 mt-8 font-semibold text-slate-800">Las 5 primeras causas, por centro</h2>
        <x-tabla :columnas="['Centro', ...$cinco->keys()->all(), 'Total del centro']">
            @foreach ($centros as $id => $centro)
                @php($propias = $porCentro[$id]['causas'] ?? null)
                <tr class="{{ $propias === null ? 'text-slate-400' : '' }}">
                    <td class="px-4 py-2">{{ $centro->nombre }}</td>
                    @foreach ($cinco->keys() as $codigo)
                        <td class="px-4 py-2 tabular-nums">{{ $propias === null ? '—' : ($propias[$codigo]['total'] ?? 0) }}</td>
                    @endforeach
                    <td class="px-4 py-2 font-medium tabular-nums">{{ $propias === null ? 'Sin datos' : collect($propias)->sum('total') }}</td>
                </tr>
            @endforeach
        </x-tabla>
    @endif
</x-consolidado>
