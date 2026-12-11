<x-layouts.app titulo="Programas materno-infantiles">
    <x-encabezado titulo="Programas materno-infantiles" :subtitulo="'Controles del '.$periodo->etiqueta().'. Nuevo = primer control del embarazo, o primer control del niño en el año.'" />
    @include('historia::reportes.partes.pestanas')

    <x-periodo :periodo="$periodo" :accion="route('historia.reportes.programas')" />

    @include('historia::reportes.partes.programas', ['datos' => $datos])
</x-layouts.app>
