<x-layouts.app titulo="Recetas · Farmacia">
    <x-encabezado titulo="Recetas" :subtitulo="$todas ? 'Todas las recetas, las más recientes primero.' : 'Por entregar: las de la historia clínica llegan solas al cerrar la consulta.'">
        <x-boton :href="route('farmacia.recetas.create')">Receta en papel</x-boton>
    </x-encabezado>
    @include('farmacia::partes.menu')

    <form method="GET" action="{{ route('farmacia.recetas.index') }}" class="mb-4 flex max-w-2xl flex-wrap items-center gap-2">
        <input type="search" name="q" value="{{ $busqueda }}" placeholder="Paciente: CI o nombre" aria-label="Buscar paciente"
               class="block flex-1 rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
        <label class="inline-flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="todas" value="1" @checked($todas) class="h-4 w-4 rounded border-slate-300 text-teal-600"> Ver también las entregadas
        </label>
        <x-boton>Buscar</x-boton>
    </form>

    <x-tabla :columnas="['Fecha', 'Paciente', 'Recetó', 'Medicamentos', 'Estado', '']">
        @forelse ($recetas as $receta)
            <tr>
                <td class="px-4 py-2 whitespace-nowrap text-slate-600">{{ $receta->emitida_en->format('d/m H:i') }}</td>
                <td class="px-4 py-2">{{ $receta->paciente->nombre_completo }} <span class="text-xs text-slate-500">{{ $receta->paciente->documento }}</span></td>
                <td class="px-4 py-2 text-slate-600">{{ $receta->quien_receto }} <span class="text-xs text-slate-400">· {{ strtolower($receta->origen->etiqueta()) }}</span></td>
                <td class="px-4 py-2 text-slate-600">{{ $receta->items->count() }}</td>
                <td class="px-4 py-2">@include('farmacia::partes.estado-receta', ['estado' => $receta->estado])</td>
                <td class="px-4 py-2 text-right">
                    <a href="{{ route('farmacia.recetas.show', $receta) }}" class="font-medium text-teal-700 hover:underline">{{ $receta->estado->abierta() ? 'Entregar' : 'Ver' }}</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">No hay recetas {{ $todas ? '' : 'por entregar' }}.</td></tr>
        @endforelse
    </x-tabla>
    <div class="mt-4">{{ $recetas->links() }}</div>
</x-layouts.app>
