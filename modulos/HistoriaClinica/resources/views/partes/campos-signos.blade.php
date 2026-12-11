{{-- Campos de signos vitales con el IMC calculado. Variable: $valores (modelo con los signos, o null). --}}
@php($numero = 'mt-1 block w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500')
<div class="grid grid-cols-2 gap-3 sm:grid-cols-4" x-data="{ peso: @js(old('peso', $valores?->peso)), talla: @js(old('talla', $valores?->talla)),
         get imc() { const p = parseFloat(this.peso), t = parseFloat(this.talla) / 100; return p > 0 && t > 0 ? (p / (t * t)).toFixed(1) : '—' } }">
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
        <div>
            <label for="campo-{{ $campo }}" class="block text-xs font-medium text-slate-600">{{ $etiqueta }} <span class="text-slate-400">({{ $unidad }})</span></label>
            <input id="campo-{{ $campo }}" name="{{ $campo }}" type="number" step="{{ $paso }}" inputmode="decimal"
                   value="{{ old($campo, $valores?->{$campo}) }}" class="{{ $numero }} @error($campo) border-red-400 @enderror"
                   @if ($campo === 'peso') x-model="peso" @elseif ($campo === 'talla') x-model="talla" @endif>
            @error($campo) <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
    @endforeach
    <div>
        <span class="block text-xs font-medium text-slate-600">IMC <span class="text-slate-400">(kg/m²)</span></span>
        <p class="mt-1 px-2 py-1.5 text-sm font-medium text-slate-800" x-text="imc"></p>
    </div>
</div>
