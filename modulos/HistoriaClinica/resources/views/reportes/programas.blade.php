<x-layouts.app titulo="Control prenatal y crecimiento">
    <x-encabezado titulo="Control prenatal y crecimiento" :subtitulo="'Controles del '.$periodo->etiqueta().'. Nuevo = primer control del embarazo, o primer control del niño en el año.'" />
    @include('historia::reportes.partes.pestanas')

    <x-periodo :periodo="$periodo" :accion="route('historia.reportes.programas')" />

    @include('historia::reportes.partes.programas', ['datos' => $datos])
</x-layouts.app>
