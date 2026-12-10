{{-- Filtro de periodo de un reporte: fechas, atajos de mes y descarga CSV. --}}
@props(['periodo', 'accion', 'parametros' => []])
@php
    $mes = fn ($inicio) => ['desde' => $inicio->toDateString(), 'hasta' => $inicio->endOfMonth()->toDateString()] + $parametros;
    $esteMes = today()->toImmutable()->startOfMonth();
@endphp
<form method="GET" action="{{ $accion }}" class="mb-6 flex flex-wrap items-end gap-4 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
    @foreach ($parametros as $nombre => $valor)
        <input type="hidden" name="{{ $nombre }}" value="{{ $valor }}">
    @endforeach
    <x-campo nombre="desde" etiqueta="Desde" tipo="date" :valor="$periodo->desde->toDateString()" />
    <x-campo nombre="hasta" etiqueta="Hasta" tipo="date" :valor="$periodo->hasta->toDateString()" />
    {{ $slot }}
    <x-boton>Ver</x-boton>
    <div class="flex flex-wrap gap-3 pb-2 text-sm">
        <a href="{{ $accion.'?'.http_build_query($mes($esteMes)) }}" class="text-teal-700 hover:underline">Este mes</a>
        <a href="{{ $accion.'?'.http_build_query($mes($esteMes->subMonth())) }}" class="text-teal-700 hover:underline">Mes anterior</a>
    </div>
    <x-boton variante="secundario" :href="$accion.'?'.http_build_query(['desde' => $periodo->desde->toDateString(), 'hasta' => $periodo->hasta->toDateString(), 'formato' => 'csv'] + $parametros)">Descargar para Excel (CSV)</x-boton>
</form>
