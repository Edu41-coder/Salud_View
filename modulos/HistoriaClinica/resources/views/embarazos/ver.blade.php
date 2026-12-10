@php
    use Modulos\HistoriaClinica\Models\Embarazo;
    $numero = 'mt-1 block w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500';
    $paciente = $embarazo->paciente;
@endphp
<x-layouts.app :titulo="'Control prenatal · '.$paciente->nombre_completo">
    <x-encabezado :titulo="'Control prenatal · '.$paciente->nombre_completo"
                  :subtitulo="$paciente->documento.' · '.$paciente->edad.' años'">
        <x-boton :href="route('historia.paciente', $paciente)" variante="secundario">Ver historia</x-boton>
    </x-encabezado>

    @if ($errors->any())
        <div class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <dl class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-5">
        @foreach (array_filter([
            'Edad gestacional hoy' => $edadHoy !== null ? Embarazo::semanas(max(0, $edadHoy)) : null,
            'FUM' => $embarazo->fum?->format('d/m/Y') ?? 'No se conoce',
            'Fecha probable de parto' => $embarazo->fpp->format('d/m/Y'),
            'Fórmula obstétrica' => "G{$embarazo->gestas} P{$embarazo->partos} C{$embarazo->cesareas} A{$embarazo->abortos}",
            'Riesgo' => $embarazo->riesgo->etiqueta(),
            'Estado' => $embarazo->enCurso() ? null : $embarazo->desenlace?->etiqueta().' · '.$embarazo->terminado_en?->format('d/m/Y'),
        ]) as $nombre => $valor)
            <div class="rounded-md border border-slate-200 bg-white px-3 py-2 shadow-sm">
                <dt class="text-xs text-slate-500">{{ $nombre }}</dt>
                <dd class="font-medium {{ $nombre === 'Riesgo' && $embarazo->riesgo->value === 'alto' ? 'text-red-700' : 'text-slate-800' }}">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>

    @if (filled($embarazo->factores_riesgo))
        <p class="mb-6 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <span class="font-semibold">Factores de riesgo:</span> {{ $embarazo->factores_riesgo }}
        </p>
    @endif

    <section class="mb-8">
        <h2 class="mb-2 font-semibold text-slate-800">Controles ({{ $embarazo->controles->count() }})</h2>
        <x-tabla :columnas="['N.º', 'Fecha', 'EG', 'Peso', 'PA', 'AU', 'FCF', 'Presentación', 'Hierro', 'Responsable']">
            @forelse ($embarazo->controles as $control)
                <tr>
                    <td class="px-4 py-2 font-medium">{{ $control->numero }}.º</td>
                    <td class="px-4 py-2 whitespace-nowrap text-slate-600">{{ $control->fecha->format('d/m/Y') }}</td>
                    <td class="px-4 py-2 whitespace-nowrap">{{ Embarazo::semanas($control->edad_gestacional) }}</td>
                    <td class="px-4 py-2">{{ $control->peso !== null ? rtrim(rtrim((string) $control->peso, '0'), '.').' kg' : '—' }}</td>
                    <td class="px-4 py-2 whitespace-nowrap {{ $control->presion_sistolica >= 140 || $control->presion_diastolica >= 90 ? 'font-semibold text-red-700' : '' }}">
                        {{ $control->presion_sistolica ? "{$control->presion_sistolica}/{$control->presion_diastolica}" : '—' }}</td>
                    <td class="px-4 py-2">{{ $control->altura_uterina ? "{$control->altura_uterina} cm" : '—' }}</td>
                    <td class="px-4 py-2">{{ $control->fcf ?? '—' }}</td>
                    <td class="px-4 py-2">{{ $control->presentacion?->etiqueta() ?? '—' }}</td>
                    <td class="px-4 py-2">{{ $control->hierro ? 'Sí' : 'No' }}</td>
                    <td class="px-4 py-2 text-slate-600">{{ $control->personal->nombre_completo }}</td>
                </tr>
                @if (filled($control->observaciones) || $control->edema)
                    <tr><td></td><td colspan="9" class="px-4 pb-2 text-sm text-slate-600">
                        @if ($control->edema)<span class="mr-2 rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-800">Edema</span>@endif
                        {{ $control->observaciones }}</td></tr>
                @endif
            @empty
                <tr><td colspan="10" class="px-4 py-6 text-center text-slate-500">Todavía no hay controles.</td></tr>
            @endforelse
        </x-tabla>
    </section>

    @if ($embarazo->enCurso())
        <div class="grid gap-6 lg:grid-cols-3">
            <form method="POST" action="{{ route('historia.embarazos.control', $embarazo) }}"
                  class="space-y-4 rounded-lg border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
                @csrf
                <h2 class="font-semibold text-slate-800">Nuevo control</h2>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div>
                        <label for="campo-fecha" class="block text-xs font-medium text-slate-600">Fecha</label>
                        <input id="campo-fecha" name="fecha" type="date" max="{{ today()->toDateString() }}" value="{{ old('fecha', today()->toDateString()) }}" class="{{ $numero }}">
                    </div>
                    @foreach ([
                        ['peso', 'Peso', 'kg', '0.01'],
                        ['presion_sistolica', 'PA sistólica', 'mmHg', '1'],
                        ['presion_diastolica', 'PA diastólica', 'mmHg', '1'],
                        ['altura_uterina', 'Altura uterina', 'cm', '1'],
                        ['fcf', 'FCF', 'lpm', '1'],
                    ] as [$campo, $etiqueta, $unidad, $paso])
                        <div>
                            <label for="campo-{{ $campo }}" class="block text-xs font-medium text-slate-600">{{ $etiqueta }} <span class="text-slate-400">({{ $unidad }})</span></label>
                            <input id="campo-{{ $campo }}" name="{{ $campo }}" type="number" step="{{ $paso }}" inputmode="decimal"
                                   value="{{ old($campo) }}" class="{{ $numero }} @error($campo) border-red-400 @enderror">
                        </div>
                    @endforeach
                    <div>
                        <label for="campo-presentacion" class="block text-xs font-medium text-slate-600">Presentación</label>
                        <select id="campo-presentacion" name="presentacion" class="{{ $numero }} bg-white">
                            <option value="">—</option>
                            @foreach ($presentaciones as $valor => $texto)
                                <option value="{{ $valor }}" @selected(old('presentacion') === $valor)>{{ $texto }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="campo-movimientos_fetales" class="block text-xs font-medium text-slate-600">Movimientos fetales</label>
                        <select id="campo-movimientos_fetales" name="movimientos_fetales" class="{{ $numero }} bg-white">
                            <option value="">No evaluado</option>
                            <option value="1" @selected(old('movimientos_fetales') === '1')>Presentes</option>
                            <option value="0" @selected(old('movimientos_fetales') === '0')>Ausentes</option>
                        </select>
                    </div>
                </div>
                <div class="flex flex-wrap gap-6">
                    <x-casilla nombre="edema" etiqueta="Edema" />
                    <x-casilla nombre="hierro" etiqueta="Se entregó sulfato ferroso" />
                </div>
                <div>
                    <label for="campo-observaciones" class="block text-sm font-medium text-slate-700">Observaciones</label>
                    <textarea id="campo-observaciones" name="observaciones" rows="2" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500">{{ old('observaciones') }}</textarea>
                </div>
                <x-boton>Registrar control</x-boton>
            </form>

            <form method="POST" action="{{ route('historia.embarazos.cerrar', $embarazo) }}"
                  class="space-y-4 self-start rounded-lg border border-slate-200 bg-white p-5 shadow-sm"
                  onsubmit="return confirm('¿Cerrar este embarazo? Ya no se podrán agregar controles.')">
                @csrf
                <h2 class="font-semibold text-slate-800">Cerrar el embarazo</h2>
                <x-seleccion nombre="desenlace" etiqueta="Desenlace" :opciones="$desenlaces" vacio="Elige…" />
                <x-campo nombre="terminado_en" etiqueta="Fecha" tipo="date" :max="today()->toDateString()" />
                <x-boton variante="secundario">Cerrar embarazo</x-boton>
            </form>
        </div>
    @endif
</x-layouts.app>
