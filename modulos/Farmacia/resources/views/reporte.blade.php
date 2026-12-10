<x-layouts.app titulo="Movimiento de medicamentos">
    <x-encabezado titulo="Farmacia" :subtitulo="'Movimiento de medicamentos del '.$periodo->etiqueta().', sacado del kárdex.'" />
    @include('farmacia::partes.menu')

    <x-periodo :periodo="$periodo" :accion="route('farmacia.reporte')" />

    @php
        $numero = fn ($n) => $n === null ? '—' : number_format($n, is_float($n) ? 1 : 0, ',', '.');
    @endphp

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Recetas recibidas</p>
            <p class="mt-1 text-3xl font-semibold text-slate-800">{{ $datos['recetas']['total'] }}</p>
            <p class="mt-1 text-xs text-slate-500">
                @foreach ($datos['recetas']['origenes'] as $origen => $n){{ $origen }}: {{ $n }}@if (! $loop->last) · @endif @endforeach
            </p>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm lg:col-span-3">
            <p class="text-sm text-slate-500">Estado de esas recetas</p>
            <div class="mt-2 flex flex-wrap gap-6">
                @foreach ($datos['recetas']['estados'] as $estado => $n)
                    <div><span class="text-2xl font-semibold text-slate-800">{{ $n }}</span> <span class="text-sm text-slate-600">{{ $estado }}</span></div>
                @endforeach
            </div>
        </div>
    </div>

    <h2 class="mb-2 font-semibold text-slate-800">Movimiento por medicamento</h2>
    <x-tabla :columnas="['Medicamento', 'Saldo inicial', 'Ingresos', 'Entregas', 'Ajustes', 'Bajas', 'Saldo final', 'CPM', 'Meses de existencia']">
        @forelse ($datos['medicamentos'] as $m)
            <tr>
                <td class="px-4 py-2">
                    {{ $m['medicamento'] }}
                    <span class="block text-xs text-slate-500">{{ $m['codigo'] ? $m['codigo'].' · ' : '' }}{{ $m['unidad'] }}</span>
                </td>
                <td class="px-4 py-2 tabular-nums">{{ $numero($m['inicial']) }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $numero($m['ingresos']) }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $numero($m['entregas']) }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $m['ajustes'] > 0 ? '+' : '' }}{{ $numero($m['ajustes']) }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $numero($m['bajas']) }}</td>
                <td class="px-4 py-2 font-semibold tabular-nums">{{ $numero($m['final']) }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $numero($m['cpm']) }}</td>
                <td class="px-4 py-2 tabular-nums {{ $m['meses_existencia'] !== null && $m['meses_existencia'] < 1 ? 'font-semibold text-red-700' : '' }}">{{ $numero($m['meses_existencia']) }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="px-4 py-3 text-slate-500">Sin movimientos ni existencias en el periodo.</td></tr>
        @endforelse
    </x-tabla>
    <p class="mt-2 text-xs text-slate-500">CPM: consumo promedio mensual (entregas del periodo por mes). Meses de existencia: cuántos meses cubre el saldo final con ese consumo; menos de 1, en rojo.</p>

    <h2 class="mb-2 mt-8 font-semibold text-slate-800">Demanda insatisfecha</h2>
    <p class="mb-3 text-sm text-slate-600">Lo recetado en el periodo que no se entregó: sirve para justificar el pedido.</p>
    <x-tabla :columnas="['Medicamento', 'No entregado (recetas cerradas)', 'Pendiente (recetas abiertas)']">
        @forelse ($datos['insatisfecha'] as $i)
            <tr>
                <td class="px-4 py-2">{{ $i['medicamento'] }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $i['no_entregado'] }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $i['pendiente'] }}</td>
            </tr>
        @empty
            <tr><td colspan="3" class="px-4 py-3 text-slate-500">Todo lo recetado en el periodo se entregó.</td></tr>
        @endforelse
    </x-tabla>
</x-layouts.app>
