@php
    $campo = 'block w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500';
@endphp
<x-layouts.app titulo="Ingreso · Farmacia">
    <x-encabezado titulo="Ingreso de medicamentos" subtitulo="Una fila por lote, tal como figura en la nota de remisión (CEASS, compra municipal, donación)." />
    @include('farmacia::partes.menu')
    @include('farmacia::partes.errores')

    <form method="POST" action="{{ route('farmacia.ingresos.store') }}" class="max-w-5xl space-y-5 rounded-lg border border-slate-200 bg-white p-6 shadow-sm"
          x-data="{ filas: @js(array_values(old('filas', [['medicamento_id' => '', 'numero' => '', 'vencimiento' => '', 'cantidad' => '']]))) }">
        @csrf
        <x-campo nombre="documento" etiqueta="Documento de respaldo" placeholder="Nota de remisión CEASS n.º 1234" required />

        <div>
            <template x-for="(fila, i) in filas" :key="i">
                <div class="mb-3 grid gap-2 rounded-md bg-slate-50 p-3 sm:grid-cols-12">
                    <div class="sm:col-span-5">
                        <label class="block text-xs font-medium text-slate-600" :for="`med-${i}`">Medicamento</label>
                        <select :id="`med-${i}`" :name="`filas[${i}][medicamento_id]`" x-model="fila.medicamento_id" class="{{ $campo }} bg-white">
                            <option value="">Elegir…</option>
                            @foreach ($medicamentos as $id => $nombre)
                                <option value="{{ $id }}">{{ $nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-600" :for="`lote-${i}`">Lote</label>
                        <input :id="`lote-${i}`" type="text" maxlength="40" :name="`filas[${i}][numero]`" x-model="fila.numero" class="{{ $campo }}">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-600" :for="`ven-${i}`">Vence</label>
                        <input :id="`ven-${i}`" type="date" :name="`filas[${i}][vencimiento]`" x-model="fila.vencimiento" class="{{ $campo }}">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-medium text-slate-600" :for="`can-${i}`">Cantidad</label>
                        <input :id="`can-${i}`" type="number" min="1" :name="`filas[${i}][cantidad]`" x-model="fila.cantidad" class="{{ $campo }}">
                    </div>
                    <div class="flex items-end sm:col-span-1">
                        <button type="button" @click="filas.splice(i, 1)" class="pb-2 text-sm text-red-600 hover:underline">Quitar</button>
                    </div>
                </div>
            </template>
            <button type="button" @click="filas.push({ medicamento_id: '', numero: '', vencimiento: '', cantidad: '' })" class="text-sm font-medium text-teal-700 hover:underline">+ Agregar lote</button>
            <p class="mt-2 text-xs text-slate-500">La cantidad va en la unidad de entrega del medicamento (comprimidos, frascos…). ¿Falta un medicamento? Agrégalo en el catálogo.</p>
        </div>

        <div class="flex gap-2 border-t border-slate-100 pt-5">
            <x-boton>Registrar ingreso</x-boton>
            <x-boton :href="route('farmacia.existencias.index')" variante="secundario">Cancelar</x-boton>
        </div>
    </form>
</x-layouts.app>
