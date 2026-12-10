@php($textarea = 'mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500')
<x-layouts.app :titulo="'Atención odontológica · '.$paciente->nombre_completo">
    <x-encabezado :titulo="($atencion ? 'Corregir atención' : 'Nueva atención').' · '.$paciente->nombre_completo"
                  :subtitulo="$paciente->documento.' · '.$paciente->edad.' años'.($atencion ? '' : ' · el odontograma empieza con el de la última atención')" />

    @if ($errors->any())
        <div class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <form method="POST" action="{{ $atencion ? route('odontologia.atenciones.update', $atencion) : route('odontologia.atenciones.store', $paciente) }}" class="space-y-6">
        @csrf
        @if ($atencion) @method('PUT') @endif

        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <label for="campo-motivo" class="block text-sm font-medium text-slate-700">Motivo de consulta</label>
            <textarea id="campo-motivo" name="motivo" rows="2" class="{{ $textarea }}">{{ old('motivo', $atencion?->motivo) }}</textarea>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-3 font-semibold text-slate-800">Odontograma</h2>
            @include('odontologia::partes.odontograma', ['marcas' => $marcas, 'editable' => true])
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm"
                 x-data="{ filas: @js(array_values($procedimientos) ?: [['tipo' => '', 'pieza' => '']]) }">
            <h2 class="mb-3 font-semibold text-slate-800">Procedimientos realizados</h2>
            <template x-for="(fila, i) in filas" :key="i">
                <div class="mb-2 flex gap-2">
                    <select :name="`procedimientos[${i}][tipo]`" x-model="fila.tipo" class="block w-64 rounded-md border border-slate-300 bg-white px-2 py-1.5 text-sm">
                        <option value="">—</option>
                        @foreach ($tipos as $valor => $texto)<option value="{{ $valor }}">{{ $texto }}</option>@endforeach
                    </select>
                    <input type="number" min="11" max="85" :name="`procedimientos[${i}][pieza]`" x-model="fila.pieza" placeholder="Pieza"
                           class="block w-24 rounded-md border border-slate-300 px-2 py-1.5 text-sm">
                    <button type="button" @click="filas.splice(i, 1)" class="text-sm text-red-700 hover:underline">Quitar</button>
                </div>
            </template>
            <button type="button" @click="filas.push({ tipo: '', pieza: '' })" class="text-sm text-teal-700 hover:underline">+ Agregar procedimiento</button>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <label for="campo-observaciones" class="block text-sm font-medium text-slate-700">Observaciones y plan de tratamiento</label>
            <textarea id="campo-observaciones" name="observaciones" rows="3" class="{{ $textarea }}">{{ old('observaciones', $atencion?->observaciones) }}</textarea>
        </section>

        <div class="flex gap-2">
            <x-boton>Guardar</x-boton>
            <x-boton :href="$atencion ? route('odontologia.atenciones.show', $atencion) : route('odontologia.paciente', $paciente)" variante="secundario">Cancelar</x-boton>
        </div>
    </form>
</x-layouts.app>
