<x-layouts.app titulo="Centros">
    <x-encabezado titulo="Centros de salud" subtitulo="Establecimientos que usan Salud View.">
        <x-boton :href="route('admin.centros.create')">Nuevo centro</x-boton>
    </x-encabezado>

    <x-tabla :columnas="['Código', 'Nombre', 'Tipo', 'Nivel', 'Municipio', 'Estado', '']">
        @forelse ($centros as $centro)
            <tr>
                <td class="px-4 py-2 font-mono">{{ $centro->codigo }}</td>
                <td class="px-4 py-2">{{ $centro->nombre }}</td>
                <td class="px-4 py-2">{{ $centro->tipo->etiqueta() }}</td>
                <td class="px-4 py-2">{{ $centro->nivel }}</td>
                <td class="px-4 py-2">{{ $centro->municipio }} ({{ $centro->departamento->value }})</td>
                <td class="px-4 py-2"><x-estado :activo="$centro->activo" /></td>
                <td class="px-4 py-2 text-right"><a href="{{ route('admin.centros.edit', $centro) }}" class="text-teal-700 hover:underline">Editar</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">Todavía no hay centros.</td></tr>
        @endforelse
    </x-tabla>

    <div class="mt-4">{{ $centros->links() }}</div>
</x-layouts.app>
