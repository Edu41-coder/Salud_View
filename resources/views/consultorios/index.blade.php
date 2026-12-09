<x-layouts.app titulo="Consultorios">
    <x-encabezado titulo="Consultorios" subtitulo="El nombre se muestra en la pantalla de turnos.">
        <x-boton :href="route('consultorios.create')">Nuevo consultorio</x-boton>
    </x-encabezado>

    <x-tabla :columnas="['Nombre', 'Estado', '']">
        @forelse ($consultorios as $consultorio)
            <tr>
                <td class="px-4 py-2">{{ $consultorio->nombre }}</td>
                <td class="px-4 py-2"><x-estado :activo="$consultorio->activo" /></td>
                <td class="px-4 py-2 text-right"><a href="{{ route('consultorios.edit', $consultorio) }}" class="text-teal-700 hover:underline">Editar</a></td>
            </tr>
        @empty
            <tr><td colspan="3" class="px-4 py-6 text-center text-slate-500">Todavía no hay consultorios.</td></tr>
        @endforelse
    </x-tabla>
</x-layouts.app>
