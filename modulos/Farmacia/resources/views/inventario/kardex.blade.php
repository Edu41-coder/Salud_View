<x-layouts.app :titulo="'Kárdex · '.$medicamento->nombre">
    <x-encabezado :titulo="$medicamento->nombre" :subtitulo="'Unidad: '.$medicamento->unidad.($medicamento->codigo_liname ? ' · LINAME '.$medicamento->codigo_liname : '').' · stock mínimo '.$medicamento->stock_minimo" />
    @include('farmacia::partes.menu')
    @include('farmacia::partes.errores')

    <h2 class="mb-2 font-semibold text-slate-800">Lotes con saldo</h2>
    <x-tabla :columnas="['Lote', 'Vence', 'Saldo', 'Ajustar o dar de baja']">
        @forelse ($lotes as $lote)
            <tr class="align-top">
                <td class="px-4 py-2 font-mono">{{ $lote->numero }}</td>
                <td class="px-4 py-2 whitespace-nowrap">
                    {{ $lote->vencimiento->format('d/m/Y') }}
                    @if ($lote->vencido())
                        <span class="ml-1 rounded bg-red-100 px-2 py-0.5 text-xs text-red-800">Vencido</span>
                    @elseif ($lote->porVencer())
                        <span class="ml-1 rounded bg-amber-100 px-2 py-0.5 text-xs text-amber-800">Por vencer</span>
                    @endif
                </td>
                <td class="px-4 py-2 font-medium">{{ $lote->cantidad }}</td>
                <td class="px-4 py-2">
                    <form method="POST" action="{{ route('farmacia.lotes.ajustar', $lote) }}" class="flex flex-wrap items-center gap-2"
                          x-data="{ tipo: '{{ $lote->vencido() ? 'baja' : 'ajuste' }}' }">
                        @csrf
                        <select name="tipo" x-model="tipo" aria-label="Tipo de movimiento" class="rounded-md border border-slate-300 bg-white px-2 py-1 text-sm">
                            <option value="ajuste">Conteo físico: quedan</option>
                            <option value="baja">Dar de baja</option>
                        </select>
                        <input type="number" name="cantidad" min="0" required aria-label="Cantidad" placeholder="Cant." class="w-20 rounded-md border border-slate-300 px-2 py-1 text-sm"
                               value="{{ $lote->vencido() ? $lote->cantidad : '' }}">
                        <input type="text" name="motivo" maxlength="200" required aria-label="Motivo" class="w-48 rounded-md border border-slate-300 px-2 py-1 text-sm"
                               :placeholder="tipo === 'baja' ? 'Motivo: vencido, dañado…' : 'Motivo: inventario mensual…'" value="{{ $lote->vencido() ? 'Vencido' : '' }}">
                        <button class="rounded-md border border-slate-300 bg-white px-3 py-1 text-sm hover:bg-slate-50">Registrar</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">No hay lotes con saldo.</td></tr>
        @endforelse
    </x-tabla>

    <h2 class="mb-2 mt-8 font-semibold text-slate-800">Kárdex</h2>
    <x-tabla :columnas="['Fecha', 'Movimiento', 'Lote', 'Cantidad', 'Saldo del lote', 'Detalle', 'Usuario']">
        @forelse ($movimientos as $mov)
            <tr>
                <td class="px-4 py-2 whitespace-nowrap text-slate-600">{{ $mov->created_at->format('d/m/Y H:i') }}</td>
                <td class="px-4 py-2">{{ $mov->tipo->etiqueta() }}</td>
                <td class="px-4 py-2 font-mono text-xs">{{ $mov->lote->numero }}</td>
                <td class="px-4 py-2 font-medium {{ $mov->cantidad < 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ $mov->cantidad > 0 ? '+' : '' }}{{ $mov->cantidad }}</td>
                <td class="px-4 py-2">{{ $mov->saldo_lote }}</td>
                <td class="px-4 py-2 text-slate-600">{{ $mov->motivo ?? '—' }}</td>
                <td class="px-4 py-2 text-slate-600">{{ $mov->usuario?->name ?? 'Sistema' }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">Sin movimientos.</td></tr>
        @endforelse
    </x-tabla>
    <div class="mt-4">{{ $movimientos->links() }}</div>
</x-layouts.app>
