<x-consolidado :contexto="$contexto" :faltan="$faltan" :centros="$centros">
    @include('referencias::partes.cifras', ['datos' => $total])

    <section class="mt-8 max-w-2xl">
        <h2 class="mb-2 font-semibold text-slate-800">Por centro</h2>
        <x-tabla :columnas="['Centro', 'Enviadas', 'Con contrarreferencia', 'Recibidas']">
            @foreach ($centros as $id => $centro)
                @php($c = $porCentro[$id] ?? null)
                <tr class="{{ $c ? '' : 'text-slate-400' }}">
                    <td class="px-4 py-2">{{ $centro->nombre }}</td>
                    <td class="px-4 py-2 tabular-nums">{{ $c['enviadas']['total'] ?? '—' }}</td>
                    <td class="px-4 py-2 tabular-nums">{{ $c['enviadas']['respondidas'] ?? '—' }}</td>
                    <td class="px-4 py-2 tabular-nums">{{ $c ? ($c['recibidas']['total'] ?? 0) : 'Sin datos' }}</td>
                </tr>
            @endforeach
        </x-tabla>
    </section>
</x-consolidado>
