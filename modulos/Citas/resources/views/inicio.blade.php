@use('Modulos\Citas\Support\PantallasCitas')
<x-layouts.app titulo="Citas">
    <x-encabezado titulo="Módulo Citas" subtitulo="Agenda, cupos por canal, ventanilla, cola de turnos y validación por QR." />

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach (PantallasCitas::para(auth()->user()) as [, , $ruta, $titulo, $descripcion])
            <a href="{{ route($ruta) }}" class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm transition hover:border-teal-500">
                <h3 class="font-semibold text-slate-800">{{ $titulo }}</h3>
                <p class="mt-1 text-sm text-slate-600">{{ $descripcion }}</p>
            </a>
        @endforeach
    </div>
</x-layouts.app>
