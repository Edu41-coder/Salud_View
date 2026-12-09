<div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-5">
    @foreach ([
        'emitidos' => 'Fichas emitidas',
        'en_espera' => 'En espera',
        'atendidos' => 'Atendidos',
        'ausentes' => 'No se presentaron',
    ] as $clave => $texto)
        <div class="rounded-lg border border-slate-200 bg-white p-3 shadow-sm">
            <p class="text-xs text-slate-500">{{ $texto }}</p>
            <p class="text-2xl font-semibold text-slate-800">{{ $indicadores[$clave] }}</p>
        </div>
    @endforeach
    <div class="rounded-lg border border-slate-200 bg-white p-3 shadow-sm">
        <p class="text-xs text-slate-500">Espera promedio</p>
        <p class="text-2xl font-semibold text-slate-800">
            {{ $indicadores['espera_promedio_min'] === null ? '—' : $indicadores['espera_promedio_min'].' min' }}
        </p>
    </div>
</div>
