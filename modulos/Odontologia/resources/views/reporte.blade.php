<x-layouts.app titulo="Atención odontológica">
    <x-encabezado titulo="Atención odontológica" :subtitulo="'Atenciones del '.$periodo->etiqueta().'. Nueva = primera del año en el centro. Los índices usan la primera atención del año de cada paciente.'" />
    <p class="mb-4 text-sm"><a href="{{ route('reportes.index') }}" class="text-teal-700 hover:underline">← Reportes</a></p>
    <x-periodo :periodo="$periodo" :accion="route('odontologia.reporte')" />
    @include('odontologia::partes.cifras', ['datos' => $datos])
</x-layouts.app>
