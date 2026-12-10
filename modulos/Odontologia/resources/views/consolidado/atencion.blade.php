<x-consolidado :contexto="$contexto" :faltan="$faltan" :centros="$centros">
    @include('odontologia::partes.cifras', ['datos' => $total])

    <section class="mt-8 max-w-2xl">
        <h2 class="mb-2 font-semibold text-slate-800">Por centro</h2>
        <x-tabla :columnas="['Centro', 'Nuevas', 'Repetidas', 'CPO-D']">
            @foreach ($centros as $id => $centro)
                @php($c = $porCentro[$id] ?? null)
                <tr class="{{ $c ? '' : 'text-slate-400' }}">
                    <td class="px-4 py-2">{{ $centro->nombre }}</td>
                    <td class="px-4 py-2 tabular-nums">{{ $c['atenciones']['nuevas'] ?? '—' }}</td>
                    <td class="px-4 py-2 tabular-nums">{{ $c['atenciones']['repetidas'] ?? '—' }}</td>
                    <td class="px-4 py-2 tabular-nums">{{ $c ? number_format(\Modulos\Odontologia\Http\Controllers\ReporteController::promedio($c['cpod'] ?? []) ?? 0, 1, ',', '') : 'Sin datos' }}</td>
                </tr>
            @endforeach
        </x-tabla>
    </section>
</x-consolidado>
