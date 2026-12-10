@php
    $textarea = 'mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500';
    $numero = 'mt-1 block w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500';
@endphp
<x-layouts.app :titulo="'Referir · '.$paciente->nombre_completo">
    <x-encabezado :titulo="'Referir · '.$paciente->nombre_completo" :subtitulo="$paciente->documento.' · '.$paciente->edad.' años · '.$paciente->sexo->etiqueta()" />

    @if ($errors->any())
        <div class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('referencias.store', $paciente) }}" class="max-w-4xl space-y-6"
          x-data="{ externo: @js(filled(old('destino_externo'))) }">
        @csrf
        <section class="space-y-4 rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="font-semibold text-slate-800">Destino</h2>
            <div x-show="! externo">
                <x-seleccion nombre="centro_destino_id" etiqueta="Establecimiento de la red" :opciones="$centros" vacio="Elige…" />
            </div>
            <div x-show="externo" x-cloak>
                <x-campo nombre="destino_externo" etiqueta="Establecimiento fuera de la red" placeholder="Hospital del Niño, La Paz" />
            </div>
            <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" x-model="externo" @change="externo ? $root.querySelector('[name=centro_destino_id]').value = '' : $root.querySelector('[name=destino_externo]').value = ''"
                       class="h-4 w-4 rounded border-slate-300 text-teal-600">
                El establecimiento no usa Salud View (se imprime la hoja)
            </label>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-campo nombre="servicio_destino" etiqueta="Servicio o especialidad" placeholder="Ginecología, Pediatría, Emergencias…" />
                <x-seleccion nombre="prioridad" etiqueta="Prioridad" :opciones="$prioridades" valor="programada" />
            </div>
        </section>

        <section class="space-y-4 rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="font-semibold text-slate-800">Hoja de referencia</h2>
            @foreach (['motivo' => ['Motivo de la referencia', 2], 'resumen' => ['Resumen clínico (anamnesis y examen físico)', 4]] as $campo => [$etiqueta, $filas])
                <div>
                    <label for="campo-{{ $campo }}" class="block text-sm font-medium text-slate-700">{{ $etiqueta }}</label>
                    <textarea id="campo-{{ $campo }}" name="{{ $campo }}" rows="{{ $filas }}" class="{{ $textarea }}">{{ old($campo) }}</textarea>
                    @error($campo) <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            @endforeach
            <div class="grid gap-4 sm:grid-cols-4">
                <x-campo nombre="diagnostico_codigo" etiqueta="CIE-10" placeholder="O14.9" />
                <div class="sm:col-span-3"><x-campo nombre="diagnostico" etiqueta="Diagnóstico presuntivo" /></div>
            </div>
            <div class="grid grid-cols-3 gap-3 sm:grid-cols-7">
                @foreach ([['presion_sistolica', 'PA sist.', '1'], ['presion_diastolica', 'PA diast.', '1'], ['frecuencia_cardiaca', 'FC', '1'], ['frecuencia_respiratoria', 'FR', '1'],
                           ['temperatura', 'T° (°C)', '0.1'], ['saturacion', 'SatO₂ %', '1'], ['peso', 'Peso (kg)', '0.01']] as [$campo, $etiqueta, $paso])
                    <div>
                        <label for="campo-{{ $campo }}" class="block text-xs font-medium text-slate-600">{{ $etiqueta }}</label>
                        <input id="campo-{{ $campo }}" name="{{ $campo }}" type="number" step="{{ $paso }}" value="{{ old($campo) }}" class="{{ $numero }}">
                    </div>
                @endforeach
            </div>
            <div>
                <label for="campo-tratamiento" class="block text-sm font-medium text-slate-700">Tratamiento inicial administrado</label>
                <textarea id="campo-tratamiento" name="tratamiento" rows="2" class="{{ $textarea }}">{{ old('tratamiento') }}</textarea>
            </div>
        </section>

        <section class="rounded-lg border border-amber-200 bg-amber-50 p-5">
            <x-casilla nombre="consentimiento" etiqueta="El paciente (o su responsable) acepta ser referido y que esta hoja se envíe al establecimiento de destino." />
            <p class="mt-2 text-xs text-amber-900">Solo viaja la hoja de referencia (no la historia clínica), cifrada con la clave de la red.</p>
        </section>

        <div class="flex gap-2">
            <x-boton>Enviar referencia</x-boton>
            <x-boton :href="route('referencias.inicio')" variante="secundario">Cancelar</x-boton>
        </div>
    </form>
</x-layouts.app>
