<x-layouts.app titulo="Catálogo · Farmacia">
    <x-encabezado titulo="Catálogo de medicamentos" subtitulo="Según la LINAME. Para cargarla completa, el técnico usa «php artisan salud:liname».">
        <x-boton :href="route('farmacia.medicamentos.create')">Agregar medicamento</x-boton>
    </x-encabezado>
    @include('farmacia::partes.menu')

    <form method="GET" action="{{ route('farmacia.medicamentos.index') }}" class="mb-4 flex max-w-xl gap-2">
        <input type="search" name="q" value="{{ $busqueda }}" placeholder="Nombre, concentración o código" aria-label="Buscar medicamento"
               class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
        <x-boton>Buscar</x-boton>
    </form>

    <x-tabla :columnas="['Código', 'Medicamento', 'Unidad', 'Mínimo', 'Estado', '']">
        @forelse ($medicamentos as $m)
            <tr>
                <td class="px-4 py-2 font-mono text-xs text-slate-600">{{ $m->codigo_liname ?? '—' }}</td>
                <td class="px-4 py-2">{{ $m->nombre }}</td>
                <td class="px-4 py-2 text-slate-600">{{ $m->unidad }}</td>
                <td class="px-4 py-2 text-slate-600">{{ $m->stock_minimo }}</td>
                <td class="px-4 py-2"><x-estado :activo="$m->activo" /></td>
                <td class="px-4 py-2 text-right"><a href="{{ route('farmacia.medicamentos.edit', $m) }}" class="font-medium text-teal-700 hover:underline">Editar</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Ningún medicamento coincide.</td></tr>
        @endforelse
    </x-tabla>
    <div class="mt-4">{{ $medicamentos->links() }}</div>
</x-layouts.app>
