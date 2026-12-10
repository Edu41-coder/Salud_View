<x-layouts.app titulo="Dosis aplicadas">
    <x-encabezado titulo="Dosis aplicadas" :subtitulo="'Vacunas aplicadas en el centro del '.$periodo->etiqueta().' (sin las copiadas del carnet físico). Edad a la fecha de la dosis.'" />
    <p class="mb-4 text-sm"><a href="{{ route('reportes.index') }}" class="text-teal-700 hover:underline">← Reportes</a></p>

    <x-periodo :periodo="$periodo" :accion="route('vacunas.reporte')" />

    <div class="mb-6 max-w-xs rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-sm text-slate-500">Dosis aplicadas</p>
        <p class="mt-1 text-3xl font-semibold text-slate-800">{{ number_format($datos['total'], 0, ',', '.') }}</p>
    </div>
    @include('vacunas::partes.tabla', ['filas' => $filas])
</x-layouts.app>
