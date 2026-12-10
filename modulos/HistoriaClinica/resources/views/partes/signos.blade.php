{{-- Signos vitales de una consulta, solo los registrados. Variable: $consulta. --}}
@php
    $signos = array_filter([
        'Presión arterial' => $consulta->presion_sistolica && $consulta->presion_diastolica ? "{$consulta->presion_sistolica}/{$consulta->presion_diastolica} mmHg" : null,
        'Frec. cardiaca' => $consulta->frecuencia_cardiaca ? "{$consulta->frecuencia_cardiaca} lpm" : null,
        'Frec. respiratoria' => $consulta->frecuencia_respiratoria ? "{$consulta->frecuencia_respiratoria} rpm" : null,
        'Temperatura' => $consulta->temperatura !== null ? "{$consulta->temperatura} °C" : null,
        'Saturación' => $consulta->saturacion ? "{$consulta->saturacion} %" : null,
        'Peso' => $consulta->peso !== null ? rtrim(rtrim((string) $consulta->peso, '0'), '.').' kg' : null,
        'Talla' => $consulta->talla !== null ? rtrim(rtrim((string) $consulta->talla, '0'), '.').' cm' : null,
        'IMC' => $consulta->imc,
    ]);
@endphp
@if ($signos === [])
    <p class="text-sm text-slate-500">Sin signos vitales registrados.</p>
@else
    <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ($signos as $nombre => $valor)
            <div class="rounded-md bg-slate-50 px-3 py-2">
                <dt class="text-xs text-slate-500">{{ $nombre }}</dt>
                <dd class="font-medium text-slate-800">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>
@endif
