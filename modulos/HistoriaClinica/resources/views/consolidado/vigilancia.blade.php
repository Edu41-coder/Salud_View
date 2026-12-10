@use('App\Enums\GrupoEtario')
<x-consolidado :contexto="$contexto" :faltan="$faltan" :centros="$centros">
    @php($eventos = $total['eventos'] ?? [])
    <x-tabla :columnas="['Evento', ...array_map(fn ($g) => $g->etiqueta(), GrupoEtario::cases()), 'F', 'M', 'Total']">
        @forelse ($eventos as $nombre => $evento)
            <tr class="{{ $evento['total'] ? '' : 'text-slate-400' }}">
                <td class="px-4 py-2">
                    <span class="{{ $evento['total'] ? 'font-medium text-slate-800' : '' }}">{{ $nombre }}</span>
                    <span class="block text-xs text-slate-400">{{ $evento['codigos'] }}</span>
                </td>
                @foreach (GrupoEtario::cases() as $grupo)
                    @php($n = array_sum($evento['matriz'][$grupo->value] ?? []))
                    <td class="px-2 py-2 text-center tabular-nums {{ $n ? 'text-slate-800' : 'text-slate-300' }}">{{ $n }}</td>
                @endforeach
                <td class="px-2 py-2 tabular-nums">{{ $evento['F'] }}</td>
                <td class="px-2 py-2 tabular-nums">{{ $evento['M'] }}</td>
                <td class="px-4 py-2 font-semibold tabular-nums">{{ $evento['total'] }}</td>
            </tr>
        @empty
            <tr><td colspan="14" class="px-4 py-3 text-slate-500">Ningún centro envió esta semana todavía.</td></tr>
        @endforelse
    </x-tabla>

    @php($conCasos = collect($eventos)->filter(fn ($e) => $e['total'] > 0))
    @if ($conCasos->isNotEmpty())
        <h2 class="mb-2 mt-8 font-semibold text-slate-800">Casos por centro</h2>
        <p class="mb-3 text-sm text-slate-600">Para ubicar dónde se concentran los casos de la semana.</p>
        <x-tabla :columnas="['Centro', ...$conCasos->keys()->all()]">
            @foreach ($centros as $id => $centro)
                @php($propios = $porCentro[$id]['eventos'] ?? null)
                <tr class="{{ $propios === null ? 'text-slate-400' : '' }}">
                    <td class="px-4 py-2">{{ $centro->nombre }}</td>
                    @foreach ($conCasos->keys() as $evento)
                        @php($n = $propios[$evento]['total'] ?? null)
                        <td class="px-4 py-2 tabular-nums {{ $n ? 'font-semibold text-slate-800' : '' }}">{{ $propios === null ? 'Sin datos' : ($n ?? 0) }}</td>
                    @endforeach
                </tr>
            @endforeach
        </x-tabla>
    @endif
</x-consolidado>
