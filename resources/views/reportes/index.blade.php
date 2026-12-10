<x-layouts.app titulo="Reportes">
    <x-encabezado titulo="Reportes" subtitulo="Informes del centro para el SNIS, la red de salud y el municipio. Solo cifras: ningún dato de pacientes." />

    @foreach ($grupos as $grupo => $reportes)
        <h2 class="mt-6 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ $grupo }}</h2>
        <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($reportes as $reporte)
                <a href="{{ route($reporte['ruta']) }}"
                   class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm transition hover:border-teal-500">
                    <h3 class="font-semibold text-slate-800">{{ $reporte['nombre'] }}</h3>
                    <p class="mt-1 text-sm text-slate-600">{{ $reporte['descripcion'] }}</p>
                </a>
            @endforeach
        </div>
    @endforeach
</x-layouts.app>
