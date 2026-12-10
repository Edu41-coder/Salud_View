@php
    $campo = 'block w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500';
@endphp
<x-layouts.app titulo="Receta en papel · Farmacia">
    <x-encabezado titulo="Receta en papel" subtitulo="Para recetas de otros establecimientos o escritas a mano. Primero busca al paciente." />
    @include('farmacia::partes.menu')
    @include('farmacia::partes.errores')

    @if (! $paciente)
        <form method="GET" action="{{ route('farmacia.recetas.create') }}" class="mb-6 flex max-w-2xl gap-2">
            <input type="search" name="q" value="{{ $busqueda }}" autofocus placeholder="CI o nombre del paciente" aria-label="Buscar paciente"
                   class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
            <x-boton>Buscar</x-boton>
        </form>

        @if ($busqueda !== '')
            <x-tabla :columnas="['Paciente', 'Documento', '']">
                @forelse ($pacientes as $p)
                    <tr>
                        <td class="px-4 py-2">{{ $p->nombre_completo }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $p->documento }}</td>
                        <td class="px-4 py-2 text-right"><a href="{{ route('farmacia.recetas.create', ['paciente' => $p->id]) }}" class="font-medium text-teal-700 hover:underline">Elegir</a></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-4 py-6 text-center text-slate-500">No está registrado. Que pase por ventanilla para registrarlo.</td></tr>
                @endforelse
            </x-tabla>
        @endif
    @else
        <form method="POST" action="{{ route('farmacia.recetas.store') }}" class="max-w-4xl space-y-5 rounded-lg border border-slate-200 bg-white p-6 shadow-sm"
              x-data="{ items: @js(array_values(old('items', [['medicamento_id' => '', 'cantidad' => '', 'indicaciones' => '']]))) }">
            @csrf
            <input type="hidden" name="paciente_id" value="{{ $paciente->id }}">
            <p class="text-slate-800"><span class="font-medium">{{ $paciente->nombre_completo }}</span> · {{ $paciente->documento }} · {{ $paciente->edad }} años
                <a href="{{ route('farmacia.recetas.create') }}" class="ml-2 text-sm text-teal-700 hover:underline">Cambiar</a></p>

            <x-campo nombre="prescriptor" etiqueta="Quién recetó" placeholder="Nombre del médico y establecimiento" required />

            <div>
                <h2 class="mb-2 text-sm font-medium text-slate-700">Medicamentos</h2>
                <template x-for="(item, i) in items" :key="i">
                    <div class="mb-3 grid gap-2 rounded-md bg-slate-50 p-3 sm:grid-cols-12">
                        <div class="sm:col-span-5">
                            <label class="block text-xs font-medium text-slate-600" :for="`med-${i}`">Medicamento</label>
                            <select :id="`med-${i}`" :name="`items[${i}][medicamento_id]`" x-model="item.medicamento_id" class="{{ $campo }} bg-white">
                                <option value="">Elegir…</option>
                                @foreach ($medicamentos as $id => $nombre)
                                    <option value="{{ $id }}">{{ $nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-slate-600" :for="`can-${i}`">Cantidad</label>
                            <input :id="`can-${i}`" type="number" min="1" :name="`items[${i}][cantidad]`" x-model="item.cantidad" class="{{ $campo }}">
                        </div>
                        <div class="sm:col-span-4">
                            <label class="block text-xs font-medium text-slate-600" :for="`ind-${i}`">Indicaciones</label>
                            <input :id="`ind-${i}`" type="text" maxlength="500" :name="`items[${i}][indicaciones]`" x-model="item.indicaciones" class="{{ $campo }}">
                        </div>
                        <div class="flex items-end sm:col-span-1">
                            <button type="button" @click="items.splice(i, 1)" class="pb-2 text-sm text-red-600 hover:underline">Quitar</button>
                        </div>
                    </div>
                </template>
                <button type="button" @click="items.push({ medicamento_id: '', cantidad: '', indicaciones: '' })" class="text-sm font-medium text-teal-700 hover:underline">+ Agregar medicamento</button>
            </div>

            <div class="flex gap-2 border-t border-slate-100 pt-5">
                <x-boton>Registrar y entregar</x-boton>
                <x-boton :href="route('farmacia.recetas.index')" variante="secundario">Cancelar</x-boton>
            </div>
        </form>
    @endif
</x-layouts.app>
