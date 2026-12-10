{{-- Dosis por vacuna y grupo de edad. Variable: $filas (ReporteController::filas). --}}
@php($grupos = \App\Enums\GrupoEtario::cases())
<x-tabla :columnas="['Vacuna', 'Dosis', ...array_map(fn ($g) => $g->etiqueta(), $grupos), 'Total']">
    @forelse ($filas as $f)
        <tr>
            <td class="px-3 py-2">{{ $f['nombre'] }}</td>
            <td class="px-3 py-2 whitespace-nowrap">{{ $f['etiqueta'] }}</td>
            @foreach ($grupos as $g)
                <td class="px-3 py-2 tabular-nums {{ ($f['grupos'][$g->value] ?? 0) ? '' : 'text-slate-300' }}">{{ $f['grupos'][$g->value] ?? 0 }}</td>
            @endforeach
            <td class="px-3 py-2 font-medium tabular-nums">{{ $f['total'] }}</td>
        </tr>
    @empty
        <tr><td colspan="{{ count($grupos) + 3 }}" class="px-4 py-6 text-center text-slate-500">Sin dosis aplicadas en el periodo.</td></tr>
    @endforelse
</x-tabla>
