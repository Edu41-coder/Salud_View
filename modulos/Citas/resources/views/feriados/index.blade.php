<x-layouts.app titulo="Feriados">
    <x-encabezado titulo="Feriados {{ $anio }}" subtitulo="Ese día los cupos quedan bloqueados en los centros afectados. Revísalos cada año: un decreto puede trasladarlos.">
        <x-boton :href="route('citas.feriados.index', ['anio' => $anio - 1])" variante="secundario">← {{ $anio - 1 }}</x-boton>
        <x-boton :href="route('citas.feriados.index', ['anio' => $anio + 1])" variante="secundario">{{ $anio + 1 }} →</x-boton>
        @can('create', \Modulos\Citas\Models\Feriado::class)
            <x-boton :href="route('citas.feriados.create')">Nuevo feriado</x-boton>
        @endcan
    </x-encabezado>

    <x-tabla :columnas="['Fecha', 'Descripción', 'Alcance', '']">
        @forelse ($feriados as $feriado)
            <tr>
                <td class="px-4 py-2 font-mono">{{ $feriado->fecha->format('d/m/Y') }} <span class="text-slate-500">{{ $feriado->fecha->locale('es')->isoFormat('ddd') }}</span></td>
                <td class="px-4 py-2">{{ $feriado->descripcion }}</td>
                <td class="px-4 py-2">{{ $feriado->departamento?->etiqueta() ?? 'Nacional' }}</td>
                <td class="px-4 py-2 text-right">
                    @can('delete', $feriado)
                        <form method="POST" action="{{ route('citas.feriados.destroy', $feriado) }}" onsubmit="return confirm('¿Eliminar este feriado?')">
                            @csrf
                            @method('DELETE')
                            <button class="text-red-700 hover:underline">Eliminar</button>
                        </form>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">No hay feriados registrados para {{ $anio }}.</td></tr>
        @endforelse
    </x-tabla>
</x-layouts.app>
