{{-- Marco de un reporte consolidado: título, ámbito, periodo y centros que faltan. --}}
@props(['contexto', 'faltan', 'centros'])
@php
    $reporte = $contexto['reporte'];
    $ambito = $contexto['ambito'];
@endphp
<x-layouts.app :titulo="$reporte['nombre'].' (consolidado)'">
    <x-encabezado :titulo="$reporte['nombre']" :subtitulo="$ambito->etiqueta().' · '.$contexto['etiquetaPeriodo'].' · '.($centros->count() - $faltan->count()).' de '.$centros->count().' centros con datos'">
        <x-boton variante="secundario" :href="route('consolidado.index', $ambito->parametros())">← Consolidado</x-boton>
    </x-encabezado>

    <form method="GET" class="mb-6 flex flex-wrap items-end gap-4 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
        <x-filtro-ambito :ambito="$ambito" :departamentos="$contexto['departamentos']" />
        <div class="min-w-72">
            <x-seleccion nombre="periodo" :etiqueta="$reporte['periodicidad'] === 'semana' ? 'Semana epidemiológica' : 'Mes'" :opciones="$contexto['periodos']" :valor="$contexto['periodo']" />
        </div>
        <x-boton>Ver</x-boton>
    </form>

    @if ($faltan->isNotEmpty())
        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-medium">Sin datos de {{ $faltan->count() }} {{ $faltan->count() === 1 ? 'centro' : 'centros' }}: las cifras están incompletas.</p>
            <p class="mt-1">{{ $faltan->pluck('nombre')->join(', ') }}. Revisa que su servidor sincronice y que el módulo esté activo.</p>
        </div>
    @endif

    {{ $slot }}

    <p class="mt-6 text-xs text-slate-500">Cifras que calcula cada centro cada noche a partir de sus registros y que llegan al central al sincronizar. Solo números: ningún dato de pacientes.</p>
</x-layouts.app>
