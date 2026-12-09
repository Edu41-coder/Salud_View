<x-layouts.app titulo="Citas">
    <x-encabezado titulo="Módulo Citas" subtitulo="Agenda, cupos por canal, ventanilla, cola de turnos y validación por QR." />

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @can('viewAny', \Modulos\Citas\Models\Horario::class)
            <a href="{{ route('citas.horarios.index') }}"
               class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm transition hover:border-teal-500">
                <h3 class="font-semibold text-slate-800">Horarios de atención</h3>
                <p class="mt-1 text-sm text-slate-600">Días, horas y cupos de cada profesional.</p>
            </a>
        @endcan
        <div class="rounded-lg border border-dashed border-slate-300 p-5 text-slate-500">
            <h3 class="font-semibold">Ventanilla y cola de turnos</h3>
            <p class="mt-1 text-sm">Próximamente (Etapas 2 y 3).</p>
        </div>
    </div>
</x-layouts.app>
