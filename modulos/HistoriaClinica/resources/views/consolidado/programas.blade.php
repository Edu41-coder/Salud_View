<x-consolidado :contexto="$contexto" :faltan="$faltan" :centros="$centros">
    @include('historia::reportes.partes.programas', ['datos' => $total])

    <section class="mt-8">
        <h2 class="mb-2 font-semibold text-slate-800">Por centro</h2>
        <x-tabla :columnas="['Centro', 'Controles prenatales', 'Primeros controles', 'Con 4.º control', 'Controles de crecimiento']">
            @foreach ($centros as $id => $centro)
                @php($c = $porCentro[$id] ?? null)
                <tr class="{{ $c ? '' : 'text-slate-400' }}">
                    <td class="px-4 py-2">{{ $centro->nombre }}</td>
                    <td class="px-4 py-2 tabular-nums">{{ $c['prenatal']['controles'] ?? '—' }}</td>
                    <td class="px-4 py-2 tabular-nums">{{ $c['prenatal']['nuevas'] ?? '—' }}</td>
                    <td class="px-4 py-2 tabular-nums">{{ $c['prenatal']['cuarto_control'] ?? '—' }}</td>
                    <td class="px-4 py-2 tabular-nums">{{ $c ? ($c['crecimiento']['controles'] ?? 0) : 'Sin datos' }}</td>
                </tr>
            @endforeach
        </x-tabla>
    </section>
</x-consolidado>
