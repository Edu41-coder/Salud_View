<x-layouts.app>
    <h1 class="text-2xl font-semibold text-slate-800">
        @if ($esCentral)
            Servidor central
        @else
            Centro de salud {{ $centro }}
        @endif
    </h1>
    <p class="mt-2 text-slate-600">
        @if ($esCentral)
            Reservas en línea, consolidación de datos y administración de los centros.
        @else
            Ventanilla, cola de turnos y validación de QR. Funciona sin internet.
        @endif
    </p>

    <h2 class="mt-8 text-sm font-semibold uppercase tracking-wide text-slate-500">Módulos activos</h2>

    @if (empty($modulos))
        <p class="mt-3 text-slate-600">No hay módulos activos. Actívalos en SALUD_MODULOS del archivo .env.</p>
    @else
        <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($modulos as $modulo)
                <a href="{{ route($modulo['ruta']) }}"
                   class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm transition hover:border-teal-500">
                    <h3 class="font-semibold text-slate-800">{{ $modulo['nombre'] }}</h3>
                    <p class="mt-1 text-sm text-slate-600">{{ $modulo['descripcion'] }}</p>
                </a>
            @endforeach
        </div>
    @endif
</x-layouts.app>
