<x-consolidado :contexto="$contexto" :faltan="$faltan" :centros="$centros">
    @php($t = $total['totales'] ?? ['nuevas' => 0, 'repetidas' => 0, 'total' => 0])
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        @include('historia::reportes.partes.tarjeta', ['titulo' => 'Consultas', 'valor' => $t['total']])
        @include('historia::reportes.partes.tarjeta', ['titulo' => 'Nuevas', 'valor' => $t['nuevas']])
        @include('historia::reportes.partes.tarjeta', ['titulo' => 'Repetidas', 'valor' => $t['repetidas']])
    </div>

    <h2 class="mb-2 font-semibold text-slate-800">Por grupo de edad y sexo</h2>
    @include('historia::reportes.partes.matriz-produccion', ['nuevas' => $total['nuevas'] ?? [], 'repetidas' => $total['repetidas'] ?? [], 'total' => $t['total']])

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section>
            <h2 class="mb-2 font-semibold text-slate-800">Por centro</h2>
            <x-tabla :columnas="['Centro', 'Nuevas', 'Repetidas', 'Total']">
                @foreach ($centros as $id => $centro)
                    @php($c = $porCentro[$id]['totales'] ?? null)
                    <tr class="{{ $c ? '' : 'text-slate-400' }}">
                        <td class="px-4 py-2">{{ $centro->nombre }}</td>
                        <td class="px-4 py-2 tabular-nums">{{ $c['nuevas'] ?? '—' }}</td>
                        <td class="px-4 py-2 tabular-nums">{{ $c['repetidas'] ?? '—' }}</td>
                        <td class="px-4 py-2 font-medium tabular-nums">{{ $c['total'] ?? 'Sin datos' }}</td>
                    </tr>
                @endforeach
            </x-tabla>
        </section>
        <section>
            <h2 class="mb-2 font-semibold text-slate-800">Por servicio</h2>
            <x-tabla :columnas="['Servicio', 'Nuevas', 'Repetidas', 'Total']">
                @forelse (collect($total['servicios'] ?? [])->sortKeys() as $servicio => $s)
                    <tr>
                        <td class="px-4 py-2">{{ $servicio }}</td>
                        <td class="px-4 py-2 tabular-nums">{{ $s['nuevas'] }}</td>
                        <td class="px-4 py-2 tabular-nums">{{ $s['repetidas'] }}</td>
                        <td class="px-4 py-2 font-medium tabular-nums">{{ $s['nuevas'] + $s['repetidas'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-3 text-slate-500">Sin consultas en el periodo.</td></tr>
                @endforelse
            </x-tabla>
        </section>
    </div>
</x-consolidado>
