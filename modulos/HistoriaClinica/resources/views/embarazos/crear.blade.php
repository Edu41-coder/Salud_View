<x-layouts.app :titulo="'Captar embarazo · '.$paciente->nombre_completo">
    <x-encabezado titulo="Captar embarazo" :subtitulo="$paciente->nombre_completo.' · '.$paciente->documento.' · '.$paciente->edad.' años'" />

    <x-formulario :accion="route('historia.embarazos.store', $paciente)" :cancelar="route('historia.paciente', $paciente)">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-campo nombre="fum" etiqueta="Fecha de la última menstruación (FUM)" tipo="date" :max="today()->toDateString()"
                     ayuda="La fecha probable de parto se calcula sola: FUM + 280 días." />
            <x-campo nombre="fpp" etiqueta="Fecha probable de parto (FPP)" tipo="date"
                     ayuda="Solo si no se conoce la FUM o si la ecografía la corrige." />
        </div>

        <fieldset>
            <legend class="text-sm font-medium text-slate-700">Fórmula obstétrica (contando este embarazo)</legend>
            <div class="mt-1 grid grid-cols-2 gap-4 sm:grid-cols-4">
                <x-campo nombre="gestas" etiqueta="Gestas" tipo="number" min="1" valor="1" />
                <x-campo nombre="partos" etiqueta="Partos" tipo="number" min="0" valor="0" />
                <x-campo nombre="cesareas" etiqueta="Cesáreas" tipo="number" min="0" valor="0" />
                <x-campo nombre="abortos" etiqueta="Abortos" tipo="number" min="0" valor="0" />
            </div>
        </fieldset>

        <fieldset>
            <legend class="text-sm font-medium text-slate-700">Datos de la madre (carnet perinatal)</legend>
            <div class="mt-1 grid gap-4 sm:grid-cols-3">
                <x-campo nombre="peso_previo" etiqueta="Peso antes del embarazo (kg)" tipo="number" step="0.1" inputmode="decimal" />
                <x-campo nombre="talla_madre" etiqueta="Talla (cm)" tipo="number" step="0.1" inputmode="decimal" />
                <x-seleccion nombre="planeado" etiqueta="¿Embarazo planeado?" :opciones="['1' => 'Sí', '0' => 'No']" vacio="No se sabe" />
            </div>
        </fieldset>

        <x-seleccion nombre="riesgo" etiqueta="Riesgo obstétrico" :opciones="$riesgos" valor="bajo" />

        <div>
            <label for="campo-factores_riesgo" class="block text-sm font-medium text-slate-700">Factores de riesgo</label>
            <textarea id="campo-factores_riesgo" name="factores_riesgo" rows="3" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500">{{ old('factores_riesgo') }}</textarea>
            <p class="mt-1 text-xs text-slate-500">Edad menor de 19 o mayor de 35, cesárea anterior, hipertensión, diabetes, anemia… Se guarda cifrado.</p>
            @error('factores_riesgo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </x-formulario>
</x-layouts.app>
