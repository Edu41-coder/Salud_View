<x-consolidado :contexto="$contexto" :faltan="$faltan" :centros="$centros">
    @include('historia::reportes.partes.enfermeria', ['datos' => $total])

    <section class="mt-8 max-w-2xl">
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
</x-consolidado>
