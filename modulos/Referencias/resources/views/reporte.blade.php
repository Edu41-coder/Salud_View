<x-layouts.app titulo="Referencias">
    <x-encabezado titulo="Referencia y contrarreferencia" :subtitulo="'Referencias del '.$periodo->etiqueta().' (sin las anuladas).'" />
    <p class="mb-4 text-sm"><a href="{{ route('reportes.index') }}" class="text-teal-700 hover:underline">← Reportes</a></p>
    <x-periodo :periodo="$periodo" :accion="route('referencias.reporte')" />
    @include('referencias::partes.cifras', ['datos' => $datos])
</x-layouts.app>
