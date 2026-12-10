@use('Modulos\Farmacia\Services\ReporteMovimiento')
<x-consolidado :contexto="$contexto" :faltan="$faltan" :centros="$centros">
    @php
        $dias = $rango->dias();
        $numero = fn ($n) => $n === null ? '—' : number_format($n, is_float($n) ? 1 : 0, ',', '.');
        $medicamentos = collect($total['medicamentos'] ?? [])->sortBy('medicamento', SORT_NATURAL | SORT_FLAG_CASE);
        $recetas = $total['recetas'] ?? ['total' => 0, 'estados' => [], 'origenes' => []];
    @endphp

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Recetas recibidas</p>
            <p class="mt-1 text-3xl font-semibold text-slate-800">{{ $recetas['total'] }}</p>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm lg:col-span-3">
            <p class="text-sm text-slate-500">Estado de esas recetas</p>
            <div class="mt-2 flex flex-wrap gap-6">
                @foreach ($recetas['estados'] as $estado => $n)
                    <div><span class="text-2xl font-semibold text-slate-800">{{ $n }}</span> <span class="text-sm text-slate-600">{{ $estado }}</span></div>
                @endforeach
            </div>
        </div>
    </div>

    <h2 class="mb-2 font-semibold text-slate-800">Movimiento del ámbito</h2>
    <x-tabla :columnas="['Medicamento', 'Saldo inicial', 'Ingresos', 'Entregas', 'Bajas', 'Saldo final', 'CPM', 'Meses de existencia']">
        @forelse ($medicamentos as $m)
            @php($ind = ReporteMovimiento::indicadores($m, $dias))
            <tr>
                <td class="px-4 py-2">{{ $m['medicamento'] }}<span class="block text-xs text-slate-500">{{ $m['codigo'] ? $m['codigo'].' · ' : '' }}{{ $m['unidad'] }}</span></td>
                <td class="px-4 py-2 tabular-nums">{{ $numero($m['inicial']) }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $numero($m['ingresos']) }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $numero($m['entregas']) }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $numero($m['bajas']) }}</td>
                <td class="px-4 py-2 font-semibold tabular-nums">{{ $numero($m['final']) }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $numero($ind['cpm']) }}</td>
                <td class="px-4 py-2 tabular-nums {{ $ind['meses_existencia'] !== null && $ind['meses_existencia'] < 1 ? 'font-semibold text-red-700' : '' }}">{{ $numero($ind['meses_existencia']) }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="px-4 py-3 text-slate-500">Sin movimientos en el periodo.</td></tr>
        @endforelse
    </x-tabla>

    @if ($medicamentos->isNotEmpty())
        <h2 class="mb-2 mt-8 font-semibold text-slate-800">Saldo final por centro</h2>
        <p class="mb-3 text-sm text-slate-600">Entre paréntesis, los meses de existencia de cada centro: en rojo, menos de un mes; en azul, más de seis (posible excedente para redistribuir).</p>
        <x-tabla :columnas="['Medicamento', ...$centros->pluck('nombre')->all()]">
            @foreach ($medicamentos as $clave => $m)
                <tr>
                    <td class="px-4 py-2">{{ $m['medicamento'] }}</td>
                    @foreach ($centros as $id => $centro)
                        @php($propio = $porCentro[$id]['medicamentos'][$clave] ?? null)
                        @if (! isset($porCentro[$id]))
                            <td class="px-4 py-2 text-slate-400">Sin datos</td>
                        @elseif ($propio === null)
                            <td class="px-4 py-2 text-slate-300">0</td>
                        @else
                            @php($meses = ReporteMovimiento::indicadores($propio, $dias)['meses_existencia'])
                            <td class="px-4 py-2 tabular-nums">
                                {{ $numero($propio['final']) }}
                                <span class="{{ $meses !== null && $meses < 1 ? 'font-semibold text-red-700' : ($meses !== null && $meses > 6 ? 'text-sky-700' : 'text-slate-500') }}">({{ $numero($meses) }})</span>
                            </td>
                        @endif
                    @endforeach
                </tr>
            @endforeach
        </x-tabla>
    @endif

    <h2 class="mb-2 mt-8 font-semibold text-slate-800">Demanda insatisfecha</h2>
    <x-tabla :columnas="['Medicamento', 'No entregado (recetas cerradas)', 'Pendiente (recetas abiertas)']">
        @forelse (collect($total['insatisfecha'] ?? [])->sortByDesc(fn ($i) => $i['no_entregado'] + $i['pendiente']) as $nombre => $i)
            <tr>
                <td class="px-4 py-2">{{ $nombre }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $i['no_entregado'] }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $i['pendiente'] }}</td>
            </tr>
        @empty
            <tr><td colspan="3" class="px-4 py-3 text-slate-500">Todo lo recetado en el periodo se entregó.</td></tr>
        @endforelse
    </x-tabla>
</x-consolidado>
