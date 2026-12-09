<x-layouts.app titulo="Servicios del centro">
    <x-encabezado titulo="Servicios del centro" subtitulo="Servicios que ofrece este centro y la letra con la que se numeran sus turnos (A-015).">
        <x-boton :href="route('centro-servicios.create')">Habilitar servicio</x-boton>
    </x-encabezado>

    <x-tabla :columnas="['Letra', 'Servicio', 'Estado', '']">
        @forelse ($centroServicios as $cs)
            <tr>
                <td class="px-4 py-2 font-mono text-lg font-semibold">{{ $cs->prefijo_turno }}</td>
                <td class="px-4 py-2">{{ $cs->servicio->nombre }}</td>
                <td class="px-4 py-2"><x-estado :activo="$cs->activo" /></td>
                <td class="px-4 py-2 text-right"><a href="{{ route('centro-servicios.edit', $cs) }}" class="text-teal-700 hover:underline">Editar</a></td>
            </tr>
        @empty
            <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">El centro todavía no tiene servicios habilitados.</td></tr>
        @endforelse
    </x-tabla>
</x-layouts.app>
