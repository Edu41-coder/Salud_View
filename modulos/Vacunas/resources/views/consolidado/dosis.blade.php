@php($filas = \Modulos\Vacunas\Http\Controllers\ReporteController::filas($total))
<x-consolidado :contexto="$contexto" :faltan="$faltan" :centros="$centros">
    <p class="mb-4 text-2xl font-semibold text-slate-800">{{ number_format($total['total'] ?? 0, 0, ',', '.') }} <span class="text-base font-normal text-slate-500">dosis aplicadas</span></p>
    @include('vacunas::partes.tabla', ['filas' => $filas])

    <section class="mt-8 max-w-xl">
        <h2 class="mb-2 font-semibold text-slate-800">Por centro</h2>
        <x-tabla :columnas="['Centro', 'Dosis aplicadas']">
            @foreach ($centros as $id => $centro)
                <tr class="{{ isset($porCentro[$id]) ? '' : 'text-slate-400' }}">
                    <td class="px-4 py-2">{{ $centro->nombre }}</td>
                    <td class="px-4 py-2 tabular-nums">{{ isset($porCentro[$id]) ? ($porCentro[$id]['total'] ?? 0) : 'Sin datos' }}</td>
                </tr>
            @endforeach
        </x-tabla>
    </section>
</x-consolidado>
