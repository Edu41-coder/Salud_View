<x-layouts.app titulo="Catálogo de servicios">
    <x-encabezado titulo="Catálogo de servicios" subtitulo="Lista nacional. Cada centro habilita los que ofrece.">
        <x-boton :href="route('admin.servicios.create')">Nuevo servicio</x-boton>
    </x-encabezado>

    <x-tabla :columnas="['Código', 'Nombre', 'Estado', '']">
        @forelse ($servicios as $servicio)
            <tr>
                <td class="px-4 py-2 font-mono">{{ $servicio->codigo }}</td>
                <td class="px-4 py-2">{{ $servicio->nombre }}</td>
                <td class="px-4 py-2"><x-estado :activo="$servicio->activo" /></td>
                <td class="px-4 py-2 text-right"><a href="{{ route('admin.servicios.edit', $servicio) }}" class="text-teal-700 hover:underline">Editar</a></td>
            </tr>
        @empty
            <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Todavía no hay servicios.</td></tr>
        @endforelse
    </x-tabla>
</x-layouts.app>
