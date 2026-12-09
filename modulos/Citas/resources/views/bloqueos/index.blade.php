<x-layouts.app titulo="Ausencias del personal">
    <x-encabezado titulo="Ausencias del personal" subtitulo="Vacaciones, capacitaciones o licencias. Los cupos libres de ese periodo quedan bloqueados.">
        <x-boton :href="route('citas.bloqueos.create')">Registrar ausencia</x-boton>
    </x-encabezado>

    <x-tabla :columnas="['Profesional', 'Desde', 'Hasta', 'Motivo', '']">
        @forelse ($bloqueos as $bloqueo)
            <tr>
                <td class="px-4 py-2">{{ $bloqueo->personal->nombre_completo }}</td>
                <td class="px-4 py-2 font-mono">{{ $bloqueo->desde->format('d/m/Y H:i') }}</td>
                <td class="px-4 py-2 font-mono">{{ $bloqueo->hasta->format('d/m/Y H:i') }}</td>
                <td class="px-4 py-2">{{ $bloqueo->motivo }}</td>
                <td class="px-4 py-2 text-right">
                    <form method="POST" action="{{ route('citas.bloqueos.destroy', $bloqueo) }}" onsubmit="return confirm('¿Eliminar esta ausencia? Sus cupos volverán a estar disponibles.')">
                        @csrf
                        @method('DELETE')
                        <button class="text-red-700 hover:underline">Eliminar</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">No hay ausencias registradas.</td></tr>
        @endforelse
    </x-tabla>
</x-layouts.app>
