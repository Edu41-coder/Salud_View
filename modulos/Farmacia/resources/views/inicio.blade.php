<x-layouts.app titulo="Farmacia">
    <x-encabezado titulo="Farmacia" subtitulo="Recetas por entregar, existencias por lote y vencimiento.">
        <x-boton :href="route('farmacia.recetas.index')">Recetas por entregar ({{ $abiertas }})</x-boton>
    </x-encabezado>
    @include('farmacia::partes.menu')

    <div class="mb-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            ['Recetas recibidas este mes', $mes['recibidas'], null],
            ['Entregadas completas', $mes['completas'], $mes['porcentaje'] !== null ? $mes['porcentaje'].' % de las recibidas' : null],
            ['Unidades entregadas este mes', number_format($mes['unidades'], 0, ',', '.'), null],
            ['Por entregar ahora', $abiertas, 'pendientes o parciales'],
        ] as [$titulo, $valor, $detalle])
            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-600">{{ $titulo }}</p>
                <p class="mt-1 text-3xl font-semibold text-slate-800">{{ $valor }}</p>
                @if ($detalle) <p class="mt-1 text-xs text-slate-500">{{ $detalle }}</p> @endif
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section>
            <h2 class="mb-2 font-semibold text-slate-800">Bajo el stock mínimo ({{ $alertas['bajo_minimo']->count() }})</h2>
            <x-tabla :columnas="['Medicamento', 'Hay', 'Mínimo']">
                @forelse ($alertas['bajo_minimo'] as $m)
                    <tr>
                        <td class="px-4 py-2"><a href="{{ route('farmacia.existencias.kardex', $m) }}" class="text-teal-700 hover:underline">{{ $m->nombre }}</a></td>
                        <td class="px-4 py-2 font-medium {{ (int) $m->disponible === 0 ? 'text-red-700' : 'text-amber-700' }}">{{ (int) $m->disponible }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $m->stock_minimo }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-4 py-6 text-center text-slate-500">Todo sobre el mínimo.</td></tr>
                @endforelse
            </x-tabla>
        </section>

        <section>
            <h2 class="mb-2 font-semibold text-slate-800">Por vencer en {{ config('farmacia.dias_alerta_vencimiento') }} días ({{ $alertas['por_vencer']->count() }})</h2>
            <x-tabla :columnas="['Medicamento', 'Lote', 'Vence', 'Hay']">
                @forelse ($alertas['por_vencer'] as $lote)
                    <tr>
                        <td class="px-4 py-2">{{ $lote->medicamento->nombre }}</td>
                        <td class="px-4 py-2 font-mono text-xs">{{ $lote->numero }}</td>
                        <td class="px-4 py-2 whitespace-nowrap text-amber-700">{{ $lote->vencimiento->format('d/m/Y') }}</td>
                        <td class="px-4 py-2">{{ $lote->cantidad }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Ningún lote por vencer.</td></tr>
                @endforelse
            </x-tabla>
        </section>

        <section>
            <h2 class="mb-2 font-semibold text-slate-800">Vencidos, por dar de baja ({{ $alertas['vencidos']->count() }})</h2>
            <x-tabla :columnas="['Medicamento', 'Lote', 'Venció', 'Hay']">
                @forelse ($alertas['vencidos'] as $lote)
                    <tr>
                        <td class="px-4 py-2"><a href="{{ route('farmacia.existencias.kardex', $lote->medicamento_id) }}" class="text-teal-700 hover:underline">{{ $lote->medicamento->nombre }}</a></td>
                        <td class="px-4 py-2 font-mono text-xs">{{ $lote->numero }}</td>
                        <td class="px-4 py-2 whitespace-nowrap text-red-700">{{ $lote->vencimiento->format('d/m/Y') }}</td>
                        <td class="px-4 py-2">{{ $lote->cantidad }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Ninguno.</td></tr>
                @endforelse
            </x-tabla>
        </section>
    </div>
</x-layouts.app>
