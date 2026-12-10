{{-- Signos vitales de la hoja de referencia, solo los registrados. Variable: $referencia. --}}
@php
    $r = $referencia;
    $signos = array_filter([
        'PA' => $r->presion_sistolica ? "{$r->presion_sistolica}/{$r->presion_diastolica} mmHg" : null,
        'FC' => $r->frecuencia_cardiaca ? "{$r->frecuencia_cardiaca} lpm" : null,
        'FR' => $r->frecuencia_respiratoria ? "{$r->frecuencia_respiratoria} rpm" : null,
        'T°' => $r->temperatura !== null ? "{$r->temperatura} °C" : null,
        'SatO₂' => $r->saturacion ? "{$r->saturacion} %" : null,
        'Peso' => $r->peso !== null ? rtrim(rtrim((string) $r->peso, '0'), '.').' kg' : null,
    ]);
@endphp
<p class="text-sm text-slate-700">{{ $signos ? collect($signos)->map(fn ($v, $k) => "{$k} {$v}")->implode(' · ') : 'Sin signos vitales registrados.' }}</p>
