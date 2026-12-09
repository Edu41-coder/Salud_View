<x-layouts.app titulo="Citas reservadas">
    <x-encabezado titulo="Citas reservadas" :subtitulo="ucfirst($fecha->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY'))">
        <x-boton :href="route('citas.reservas.index', ['fecha' => $fecha->copy()->subDay()->toDateString()])" variante="secundario">← Anterior</x-boton>
        <x-boton :href="route('citas.reservas.index')" variante="secundario">Hoy</x-boton>
        <x-boton :href="route('citas.reservas.index', ['fecha' => $fecha->copy()->addDay()->toDateString()])" variante="secundario">Siguiente →</x-boton>
    </x-encabezado>

    @include('citas::partes.errores')

    <p class="mb-4 text-sm text-slate-600">Para reservar, busca al paciente en la <a href="{{ route('citas.ventanilla.index') }}" class="text-teal-700 underline">ventanilla</a> y elige «Reservar para otro día».</p>

    <x-tabla :columnas="['Hora', 'Paciente', 'Servicio', 'Profesional', 'Código', '']">
        @forelse ($citas as $cita)
            <tr>
                <td class="px-4 py-2 font-mono">{{ substr($cita->cupo->hora, 0, 5) }}</td>
                <td class="px-4 py-2">{{ $cita->paciente->nombre_completo }}<span class="block text-xs text-slate-500">{{ $cita->paciente->documento }}</span></td>
                <td class="px-4 py-2">{{ $cita->cupo->servicio->nombre }}</td>
                <td class="px-4 py-2 text-slate-600">{{ $cita->cupo->personal->nombre_completo }}</td>
                <td class="px-4 py-2 font-mono">{{ $cita->codigo_corto }}</td>
                <td class="px-4 py-2 text-right">
                    <a href="{{ route('citas.reservas.comprobante', $cita) }}" target="_blank" class="text-teal-700 hover:underline">Comprobante</a>
                    <form method="POST" action="{{ route('citas.reservas.cancelar', $cita) }}" class="inline"
                          onsubmit="return confirm('¿Cancelar esta cita? El horario volverá a estar disponible.')">
                        @csrf
                        <button class="ml-2 text-red-700 hover:underline">Cancelar</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">No hay citas reservadas para este día.</td></tr>
        @endforelse
    </x-tabla>
</x-layouts.app>
