@php($texto = 'mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500')
<x-layouts.app :titulo="'Atención de enfermería · '.$paciente->nombre_completo">
    <x-encabezado :titulo="$atencion ? 'Corregir la atención de enfermería' : 'Atención de enfermería'"
                  :subtitulo="$paciente->nombre_completo.' · '.$paciente->documento.' · '.$paciente->edad.' años · '.$paciente->sexo->etiqueta()" />

    <p class="mb-4 max-w-3xl text-sm text-slate-600">
        Para lo que enfermería hace sin médico: curaciones, inyectables, nebulizaciones, controles… Puedes corregirla hoy; desde mañana solo admite aclaraciones.
        Si el paciente va a pasar al consultorio, usa la <a href="{{ route('historia.preconsultas.create', $paciente) }}" class="text-teal-700 hover:underline">preconsulta</a>.
    </p>

    <x-formulario :accion="$atencion ? route('historia.enfermeria.update', $atencion) : route('historia.enfermeria.store', $paciente)"
                  :metodo="$atencion ? 'PUT' : 'POST'"
                  :cancelar="$atencion ? route('historia.enfermeria.show', $atencion) : route('historia.paciente', $paciente)">
        <div>
            <label for="campo-motivo" class="block text-sm font-medium text-slate-700">Motivo</label>
            <textarea id="campo-motivo" name="motivo" rows="2" class="{{ $texto }}">{{ old('motivo', $atencion?->motivo) }}</textarea>
            @error('motivo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <fieldset>
            <legend class="text-sm font-medium text-slate-700">Procedimientos</legend>
            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                @foreach ($procedimientos as $valor => $etiqueta)
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="procedimientos[]" value="{{ $valor }}" @checked(in_array($valor, $marcados, true))
                               class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                        {{ $etiqueta }}
                    </label>
                @endforeach
            </div>
            @error('procedimientos') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            @error('procedimientos.*') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </fieldset>

        <div>
            <p class="mb-2 text-sm font-medium text-slate-700">Signos vitales <span class="font-normal text-slate-500">(los que tomaste)</span></p>
            @include('historia::partes.campos-signos', ['valores' => $atencion])
        </div>

        @if ($atencion)
            @if ($atencion->medicamentos->isNotEmpty())
                <div class="rounded-md bg-slate-50 p-3 text-sm text-slate-600">
                    <p class="font-medium text-slate-700">Medicamentos aplicados</p>
                    <ul class="mt-1 list-inside list-disc">
                        @foreach ($atencion->medicamentos as $m)
                            <li>{{ $m->medicamento }}{{ $m->cantidad ? ' × '.$m->cantidad : '' }}{{ filled($m->indicaciones) ? ' · '.$m->indicaciones : '' }}</li>
                        @endforeach
                    </ul>
                    <p class="mt-1 text-xs">Los medicamentos no se corrigen{{ $atencion->receta_emitida_en ? ' (ya se pidieron a la farmacia)' : '' }}: si hace falta, agrega una aclaración mañana.</p>
                </div>
            @endif
        @else
            <fieldset>
                <legend class="text-sm font-medium text-slate-700">Medicamentos aplicados <span class="font-normal text-slate-500">(si corresponde)</span></legend>
                <div class="mt-2 space-y-2">
                    @for ($i = 0; $i < 3; $i++)
                        <div class="grid gap-2 sm:grid-cols-6">
                            <input name="medicamentos[{{ $i }}][medicamento]" value="{{ old("medicamentos.$i.medicamento") }}" placeholder="Medicamento y concentración"
                                   aria-label="Medicamento {{ $i + 1 }}" class="{{ $texto }} sm:col-span-3">
                            <input name="medicamentos[{{ $i }}][cantidad]" value="{{ old("medicamentos.$i.cantidad") }}" type="number" min="1" placeholder="Cant."
                                   aria-label="Cantidad {{ $i + 1 }}" class="{{ $texto }}">
                            <input name="medicamentos[{{ $i }}][indicaciones]" value="{{ old("medicamentos.$i.indicaciones") }}" placeholder="Dosis y vía"
                                   aria-label="Dosis y vía {{ $i + 1 }}" class="{{ $texto }} sm:col-span-2">
                        </div>
                    @endfor
                </div>
                @error('medicamentos.*.medicamento') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                @error('medicamentos.*.cantidad') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                <div class="mt-3">
                    <x-casilla nombre="pedir_farmacia" etiqueta="Salen de la farmacia del centro: pedirlos como receta" :marcado="true" />
                    <p class="mt-1 text-xs text-slate-500">La farmacia los recibe como una receta por entregar y los descuenta de su stock. Desmárcalo si el paciente trajo el medicamento.</p>
                </div>
            </fieldset>
        @endif

        <div>
            <label for="campo-observaciones" class="block text-sm font-medium text-slate-700">Observaciones</label>
            <textarea id="campo-observaciones" name="observaciones" rows="3" class="{{ $texto }}">{{ old('observaciones', $atencion?->observaciones) }}</textarea>
            <p class="mt-1 text-xs text-slate-500">Lo que hiciste y lo que indicaste. Motivo y observaciones se guardan cifrados.</p>
            @error('observaciones') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </x-formulario>
</x-layouts.app>
