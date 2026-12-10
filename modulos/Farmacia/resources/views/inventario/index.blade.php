<x-layouts.app titulo="Existencias · Farmacia">
    <x-encabezado titulo="Existencias" subtitulo="Saldo sin vencer de cada medicamento en este centro. Abre uno para ver sus lotes y su kárdex.">
        <x-boton :href="route('farmacia.ingresos.create')">Registrar ingreso</x-boton>
    </x-encabezado>
    @include('farmacia::partes.menu')

    <form method="GET" action="{{ route('farmacia.existencias.index') }}" class="mb-4 flex max-w-2xl flex-wrap items-center gap-2">
        <input type="search" name="q" value="{{ $busqueda }}" placeholder="Nombre, concentración o código" aria-label="Buscar medicamento"
               class="block flex-1 rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="todos" value="1" @checked($todos) class="h-4 w-4 rounded border-slate-300 text-teal-600"> Incluir los que no hay
        </label>
        <x-boton>Buscar</x-boton>
    </form>

    <x-tabla :columnas="['Medicamento', 'Disponible', 'Mínimo', 'Próximo vencimiento', 'Vencido', '']">
        @forelse ($medicamentos as $m)
            @php
                $disponible = (int) $m->disponible;
                $proximo = $m->proximo_vencimiento ? \Illuminate\Support\Carbon::parse($m->proximo_vencimiento) : null;
                $alerta = $proximo && $proximo->lte(today()->addDays((int) config('farmacia.dias_alerta_vencimiento')));
            @endphp
            <tr>
                <td class="px-4 py-2">{{ $m->nombre }} <span class="text-xs text-slate-500">{{ $m->unidad }}</span></td>
                <td class="px-4 py-2 font-medium {{ $disponible === 0 ? 'text-red-700' : ($disponible < $m->stock_minimo ? 'text-amber-700' : 'text-slate-800') }}">{{ number_format($disponible, 0, ',', '.') }}</td>
                <td class="px-4 py-2 text-slate-600">{{ $m->stock_minimo ?: '—' }}</td>
                <td class="px-4 py-2 whitespace-nowrap {{ $alerta ? 'text-amber-700' : 'text-slate-600' }}">{{ $proximo?->format('d/m/Y') ?? '—' }}</td>
                <td class="px-4 py-2 {{ $m->vencido ? 'font-medium text-red-700' : 'text-slate-400' }}">{{ (int) $m->vencido ?: '—' }}</td>
                <td class="px-4 py-2 text-right"><a href="{{ route('farmacia.existencias.kardex', $m) }}" class="font-medium text-teal-700 hover:underline">Kárdex</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Sin existencias. Registra el primer ingreso.</td></tr>
        @endforelse
    </x-tabla>
    <div class="mt-4">{{ $medicamentos->links() }}</div>
</x-layouts.app>
