<x-layouts.app titulo="Ficha {{ $turno->numero }}">
    <div class="mx-auto max-w-md rounded-lg border border-slate-200 bg-white p-8 text-center shadow-sm">
        <p class="text-sm font-medium uppercase tracking-wide text-slate-500">Turno</p>
        <p class="my-2 font-mono text-7xl font-bold text-teal-700">{{ $turno->numero }}</p>
        <p class="text-lg text-slate-800">{{ $turno->servicio->nombre }} · {{ $turno->consultorio->nombre }}</p>
        <p class="text-sm text-slate-600">{{ $turno->personal->nombre_completo }}</p>
        <p class="mt-4 text-sm text-slate-600">
            {{ $estimacion['adelante'] === 0 ? 'Es el próximo en ser atendido.' : $estimacion['adelante'].' persona(s) antes' }}
            · hora aproximada {{ $estimacion['hora'] }}
        </p>

        <div class="mt-6 flex flex-wrap justify-center gap-2">
            <x-boton :href="route('citas.ventanilla.ticket', $turno)" target="_blank">Imprimir ticket</x-boton>
            <x-boton :href="route('citas.ventanilla.index')" variante="secundario">Siguiente paciente</x-boton>
        </div>
    </div>
</x-layouts.app>
