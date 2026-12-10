@php
    $textarea = 'mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500';
    $numero = 'mt-1 block w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500';
@endphp
<x-layouts.app :titulo="'Consulta · '.$consulta->paciente->nombre_completo">
    <x-encabezado :titulo="$consulta->paciente->nombre_completo"
                  :subtitulo="$consulta->paciente->documento.' · '.$consulta->paciente->edad.' años · '.$consulta->paciente->sexo->etiqueta().' · consulta del '.$consulta->atendida_en->format('d/m/Y H:i').($consulta->primera_vez ? ' · primera del año' : '')">
        <x-boton :href="route('historia.paciente', $consulta->paciente)" variante="secundario">Ver historia</x-boton>
    </x-encabezado>

    @if ($errors->any())
        <div class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if (filled($antecedentes?->alergias))
        <p class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <span class="font-semibold">Alergias:</span> {{ $antecedentes->alergias }}
        </p>
    @endif

    @if ($preconsulta)
        <div class="mb-6 rounded-md border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
            <p><span class="font-semibold">Preconsulta de enfermería</span> ({{ $preconsulta->personal->nombre_completo }}, {{ $preconsulta->tomada_en->format('H:i') }}): sus signos vitales ya están en el formulario; puedes corregirlos.</p>
            @if (filled($preconsulta->nota))
                <p class="mt-1"><span class="font-semibold">Nota:</span> {{ $preconsulta->nota }}</p>
            @endif
        </div>
    @endif

    <form method="POST" action="{{ route('historia.consultas.update', $consulta) }}" class="space-y-6"
          x-data="{ cambios: false }" @input="cambios = true" @submit="cambios = false"
          x-init="window.addEventListener('beforeunload', e => { if (cambios) { e.preventDefault(); e.returnValue = '' } })">
        @csrf
        @method('PUT')

        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm"
                 x-data="{ peso: @js(old('peso', $consulta->peso)), talla: @js(old('talla', $consulta->talla)),
                           get imc() { const p = parseFloat(this.peso), t = parseFloat(this.talla) / 100; return p > 0 && t > 0 ? (p / (t * t)).toFixed(1) : '—' } }">
            <h2 class="mb-3 font-semibold text-slate-800">Signos vitales</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-9">
                @foreach ([
                    ['presion_sistolica', 'PA sistólica', 'mmHg', '1'],
                    ['presion_diastolica', 'PA diastólica', 'mmHg', '1'],
                    ['frecuencia_cardiaca', 'Frec. cardiaca', 'lpm', '1'],
                    ['frecuencia_respiratoria', 'Frec. respiratoria', 'rpm', '1'],
                    ['temperatura', 'Temperatura', '°C', '0.1'],
                    ['saturacion', 'Saturación', '%', '1'],
                    ['peso', 'Peso', 'kg', '0.01'],
                    ['talla', 'Talla', 'cm', '0.1'],
                ] as [$campo, $etiqueta, $unidad, $paso])
                    <div class="flex flex-col justify-between">
                        <label for="campo-{{ $campo }}" class="block text-xs font-medium text-slate-600">{{ $etiqueta }} <span class="text-slate-400">({{ $unidad }})</span></label>
                        <input id="campo-{{ $campo }}" name="{{ $campo }}" type="number" step="{{ $paso }}" inputmode="decimal"
                               value="{{ old($campo, $consulta->{$campo}) }}" class="{{ $numero }} @error($campo) border-red-400 @enderror"
                               @if ($campo === 'peso') x-model="peso" @elseif ($campo === 'talla') x-model="talla" @endif>
                    </div>
                @endforeach
                <div class="flex flex-col justify-between">
                    <span class="block text-xs font-medium text-slate-600">IMC <span class="text-slate-400">(kg/m²)</span></span>
                    <p class="mt-1 px-2 py-1.5 text-sm font-medium text-slate-800" x-text="imc"></p>
                </div>
            </div>
        </section>

        <section class="space-y-4 rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            @foreach ([
                'motivo' => ['Motivo de consulta', 2, 'Con las palabras del paciente. Obligatorio para cerrar.'],
                'enfermedad_actual' => ['Enfermedad actual', 4, 'Inicio, evolución y síntomas.'],
                'examen_fisico' => ['Examen físico', 4, null],
            ] as $campo => [$etiqueta, $filas, $ayuda])
                <div>
                    <label for="campo-{{ $campo }}" class="block text-sm font-medium text-slate-700">{{ $etiqueta }}</label>
                    <textarea id="campo-{{ $campo }}" name="{{ $campo }}" rows="{{ $filas }}" class="{{ $textarea }} @error($campo) border-red-400 @enderror">{{ old($campo, $consulta->{$campo}) }}</textarea>
                    @if ($ayuda) <p class="mt-1 text-xs text-slate-500">{{ $ayuda }}</p> @endif
                </div>
            @endforeach
        </section>

        {{-- Diagnósticos CIE-10: búsqueda en el catálogo local. --}}
        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm"
                 x-data="{
                    filas: @js($diagnosticos),
                    principal: @js($principal),
                    busqueda: '',
                    resultados: [],
                    buscando: false,
                    async buscar() {
                        const q = this.busqueda.trim();
                        if (q.length < 2) { this.resultados = []; return; }
                        this.buscando = true;
                        try {
                            const r = await fetch('{{ route('historia.cie10') }}?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
                            this.resultados = r.ok ? await r.json() : [];
                        } finally { this.buscando = false; }
                    },
                    agregar(d) {
                        if (! this.filas.some(f => f.codigo === d.codigo)) {
                            this.filas.push({ codigo: d.codigo, descripcion: d.descripcion, tipo: 'presuntivo' });
                        }
                        this.busqueda = ''; this.resultados = [];
                    },
                    quitar(i) {
                        this.filas.splice(i, 1);
                        if (this.principal >= this.filas.length) this.principal = 0;
                    },
                 }">
            <h2 class="font-semibold text-slate-800">Diagnósticos (CIE-10)</h2>
            <p class="mb-3 text-sm text-slate-600">Busca por código o por nombre. Al menos uno para cerrar; marca cuál es el principal.</p>

            <div class="relative max-w-xl">
                <input type="search" x-model="busqueda" @input.debounce.250ms="buscar()" @keydown.enter.prevent="resultados.length && agregar(resultados[0])"
                       placeholder="Ej.: J06 o faringitis" aria-label="Buscar diagnóstico CIE-10" class="{{ $textarea }}">
                <ul x-show="resultados.length" x-cloak class="absolute z-10 mt-1 max-h-72 w-full overflow-auto rounded-md border border-slate-200 bg-white text-sm shadow-lg">
                    <template x-for="r in resultados" :key="r.codigo">
                        <li><button type="button" @click="agregar(r)" class="w-full px-3 py-2 text-left hover:bg-teal-50">
                            <span class="font-mono font-semibold" x-text="r.codigo"></span> <span x-text="r.descripcion"></span>
                        </button></li>
                    </template>
                </ul>
                <p x-show="busqueda.trim().length >= 2 && ! buscando && ! resultados.length" x-cloak class="mt-1 text-xs text-slate-500">
                    Sin resultados. Si falta un código, pide al técnico que importe el catálogo CIE-10 oficial.
                </p>
            </div>

            <table class="mt-4 min-w-full text-sm" x-show="filas.length" x-cloak>
                <thead><tr class="text-left text-slate-600">
                    <th class="py-1 pr-3 font-medium">Principal</th><th class="py-1 pr-3 font-medium">Diagnóstico</th><th class="py-1 pr-3 font-medium">Tipo</th><th></th>
                </tr></thead>
                <tbody>
                    <template x-for="(fila, i) in filas" :key="fila.codigo">
                        <tr class="border-t border-slate-100">
                            <td class="py-2 pr-3"><input type="radio" name="principal" :value="i" x-model.number="principal" class="h-4 w-4 text-teal-600" :aria-label="'Principal: ' + fila.codigo"></td>
                            <td class="py-2 pr-3">
                                <input type="hidden" :name="`diagnosticos[${i}][codigo]`" :value="fila.codigo">
                                <span class="font-mono font-semibold" x-text="fila.codigo"></span> <span x-text="fila.descripcion"></span>
                            </td>
                            <td class="py-2 pr-3">
                                <select :name="`diagnosticos[${i}][tipo]`" x-model="fila.tipo" class="rounded-md border border-slate-300 bg-white px-2 py-1 text-sm">
                                    @foreach ($tipos as $valor => $etiqueta)
                                        <option value="{{ $valor }}">{{ $etiqueta }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="py-2 text-right"><button type="button" @click="quitar(i)" class="text-sm text-red-600 hover:underline">Quitar</button></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </section>

        <section class="space-y-4 rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <div>
                <label for="campo-plan" class="block text-sm font-medium text-slate-700">Plan y tratamiento</label>
                <textarea id="campo-plan" name="plan" rows="3" class="{{ $textarea }}">{{ old('plan', $consulta->plan) }}</textarea>
                <p class="mt-1 text-xs text-slate-500">Indicaciones, exámenes solicitados, referencia, próximo control.</p>
            </div>

            <div x-data="{ items: @js(array_values($prescripciones)) }">
                <h2 class="font-semibold text-slate-800">Receta</h2>
                <p class="mb-3 text-sm text-slate-600">Se emite al cerrar la consulta y se puede imprimir.</p>
                <template x-for="(item, i) in items" :key="i">
                    <div class="mb-3 grid gap-2 rounded-md bg-slate-50 p-3 sm:grid-cols-12">
                        <div class="sm:col-span-5">
                            <label class="block text-xs font-medium text-slate-600" :for="`med-${i}`">Medicamento, concentración y forma</label>
                            <input :id="`med-${i}`" type="text" maxlength="150" :name="`prescripciones[${i}][medicamento]`" x-model="item.medicamento" class="{{ $numero }}" placeholder="Paracetamol 500 mg comprimidos">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-medium text-slate-600" :for="`can-${i}`">Cantidad</label>
                            <input :id="`can-${i}`" type="number" min="1" :name="`prescripciones[${i}][cantidad]`" x-model="item.cantidad" class="{{ $numero }}">
                        </div>
                        <div class="sm:col-span-4">
                            <label class="block text-xs font-medium text-slate-600" :for="`ind-${i}`">Indicaciones</label>
                            <input :id="`ind-${i}`" type="text" maxlength="500" :name="`prescripciones[${i}][indicaciones]`" x-model="item.indicaciones" class="{{ $numero }}" placeholder="1 cada 8 horas por 5 días">
                        </div>
                        <div class="flex items-end sm:col-span-1">
                            <button type="button" @click="items.splice(i, 1)" class="pb-2 text-sm text-red-600 hover:underline">Quitar</button>
                        </div>
                    </div>
                </template>
                <button type="button" @click="items.push({ medicamento: '', cantidad: '', indicaciones: '' })" class="text-sm font-medium text-teal-700 hover:underline">+ Agregar medicamento</button>
            </div>
        </section>

        <div class="flex flex-wrap items-center gap-2">
            <x-boton name="accion" value="guardar" variante="secundario">Guardar borrador</x-boton>
            <x-boton name="accion" value="cerrar" onclick="return confirm('¿Cerrar la consulta? Ya no se podrá modificar: solo agregar aclaraciones.')">Cerrar consulta</x-boton>
            <p class="text-sm text-slate-500">Una consulta cerrada queda firmada con tu nombre y ya no cambia.</p>
        </div>
    </form>

    <form method="POST" action="{{ route('historia.consultas.destroy', $consulta) }}" class="mt-6"
          onsubmit="return confirm('¿Descartar este borrador?')">
        @csrf
        @method('DELETE')
        <button class="text-sm text-red-600 hover:underline">Descartar borrador</button>
    </form>
</x-layouts.app>
