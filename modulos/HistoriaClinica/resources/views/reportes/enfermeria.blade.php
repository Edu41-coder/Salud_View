<x-layouts.app titulo="Atención de enfermería">
    <x-encabezado titulo="Atención de enfermería" :subtitulo="'Atenciones de enfermería del '.$periodo->etiqueta().'. Nueva = primera del año en el centro.'" />
    @include('historia::reportes.partes.pestanas')

    <x-periodo :periodo="$periodo" :accion="route('historia.reportes.enfermeria')" />
    @include('historia::reportes.partes.enfermeria', ['datos' => $datos])
</x-layouts.app>
