@use('Modulos\Citas\Enums\EstadoTurno')
@php($acciones = app(\App\Support\AccionesPaciente::class))
<x-layouts.app titulo="Cola para enfermería">
    <div x-data x-init="setInterval(() => location.reload(), 30000)">
        <x-encabezado titulo="Cola para enfermería"
                      subtitulo="Pacientes que esperan en cada consultorio, en el orden en que los llamará el médico. Se actualiza sola." />

        @if ($colas->isEmpty())
            <div class="rounded-lg border border-dashed border-slate-300 p-6 text-center text-slate-500">Nadie en espera por ahora.</div>
        @else
            <div class="grid gap-6 xl:grid-cols-2">
                @foreach ($colas as $turnos)
                    @php($primero = $turnos->first())
                    <section>
                        <h2 class="mb-2 font-semibold text-slate-800">{{ $primero->consultorio?->nombre ?? 'Consultorio' }}
                            <span class="font-normal text-slate-500">· {{ $primero->personal?->nombre_completo }} · {{ $primero->servicio?->nombre }} ({{ $turnos->count() }})</span></h2>
                        <x-tabla :columnas="['Turno', 'Paciente', 'Llegó', '']">
                            @foreach ($turnos as $turno)
                                @php($paciente = $turno->cita->paciente)
                                <tr>
                                    <td class="px-4 py-2 font-mono font-semibold">{{ $turno->numero }}</td>
                                    <td class="px-4 py-2">
                                        {{ $paciente->nombre_completo }}
                                        <span class="block text-xs text-slate-500">{{ $paciente->edad }} años
                                            @if ($turno->cita->prioridad) · <span class="text-amber-700">{{ $turno->cita->prioridad->etiqueta() }}</span> @endif
                                            @if ($turno->estado === EstadoTurno::Llamado) · <span class="text-teal-700">llamado al consultorio</span> @endif
                                        </span>
                                    </td>
                                    <td class="px-4 py-2 text-slate-600">{{ $turno->created_at->format('H:i') }}</td>
                                    <td class="px-4 py-2 text-right">
                                        @foreach ($acciones->para($paciente, auth()->user(), ['preconsulta' => route('citas.enfermeria.index')]) as $enlace)
                                            <a href="{{ $enlace['url'] }}" class="ml-3 whitespace-nowrap text-sm font-medium text-teal-700 hover:underline">{{ $enlace['etiqueta'] }}</a>
                                        @endforeach
                                    </td>
                                </tr>
                            @endforeach
                        </x-tabla>
                    </section>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.app>
