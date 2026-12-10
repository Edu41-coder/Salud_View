@use('Modulos\Citas\Enums\EstadoTurno')
<x-layouts.app titulo="Consultorio">
    <div x-data x-init="setInterval(() => { if (! document.querySelector('form:focus-within')) location.reload() }, 20000)">
        <x-encabezado titulo="Consultorio"
                      :subtitulo="$profesional ? $profesional->nombre_completo.' · cola de hoy (se actualiza sola)' : 'Cola de pacientes del día'" />

        @if ($esAdmin)
            <form method="GET" action="{{ route('citas.consultorio.index') }}" class="mb-6 flex max-w-xl items-end gap-2">
                <div class="flex-1">
                    <x-seleccion nombre="personal_id" etiqueta="Profesional" :opciones="$profesionales" :valor="$profesional?->id" vacio="Elegir…" />
                </div>
                <x-boton>Ver cola</x-boton>
            </form>
        @endif

        @include('citas::partes.errores')

        @if (! $profesional)
            <div class="rounded-lg border border-dashed border-slate-300 p-6 text-center text-slate-500">
                {{ $esAdmin ? 'Elige un profesional para ver su cola.' : 'Tu cuenta no está vinculada a un profesional de este centro. Pide al administrador que la vincule en «Personal».' }}
            </div>
        @else
            @include('citas::partes.indicadores', ['indicadores' => $indicadores])

            <div class="grid gap-6 lg:grid-cols-5">
                <section class="lg:col-span-2">
                    <h2 class="mb-2 font-semibold text-slate-800">Paciente actual</h2>
                    <div class="rounded-lg border border-slate-200 bg-white p-6 text-center shadow-sm">
                        @if ($actual)
                            <p class="font-mono text-5xl font-bold text-teal-700">{{ $actual->numero }}</p>
                            <p class="mt-2 text-lg font-medium text-slate-800">{{ $actual->cita->paciente->nombre_completo }}</p>
                            <p class="text-sm text-slate-600">{{ $actual->cita->paciente->documento }} · {{ $actual->cita->paciente->edad }} años</p>
                            <p class="mt-2">@include('citas::partes.estado-turno', ['estado' => $actual->estado])
                                @if ($actual->veces_llamado > 1) <span class="text-xs text-slate-500">llamado {{ $actual->veces_llamado }} veces</span> @endif
                            </p>

                            {{-- Enlaces de otros módulos activos (p. ej. la historia clínica del paciente). --}}
                            @if ($acciones = app(\App\Support\AccionesPaciente::class)->para($actual->cita->paciente, auth()->user()))
                                <p class="mt-3 flex flex-wrap justify-center gap-3 text-sm">
                                    @foreach ($acciones as $enlace)
                                        <a href="{{ $enlace['url'] }}" target="_blank" class="font-medium text-teal-700 hover:underline">{{ $enlace['etiqueta'] }} ↗</a>
                                    @endforeach
                                </p>
                            @endif

                            <div class="mt-5 flex flex-wrap justify-center gap-2">
                                @php($accion = fn (string $a) => route('citas.consultorio.accion', array_filter(['turno' => $actual, 'accion' => $a, 'personal_id' => $esAdmin ? $profesional->id : null])))
                                @if ($actual->estado === EstadoTurno::Llamado)
                                    <form method="POST" action="{{ $accion('atender') }}">@csrf <x-boton>Llegó: atender</x-boton></form>
                                    <form method="POST" action="{{ $accion('volver-a-llamar') }}">@csrf <x-boton variante="secundario">Volver a llamar</x-boton></form>
                                    <form method="POST" action="{{ $accion('ausente') }}">@csrf <x-boton variante="peligro">No se presentó</x-boton></form>
                                @else
                                    <form method="POST" action="{{ $accion('finalizar') }}">@csrf <x-boton>Finalizar atención</x-boton></form>
                                @endif
                            </div>
                        @else
                            <p class="text-slate-500">No hay ningún paciente llamado.</p>
                            <form method="POST" action="{{ route('citas.consultorio.llamar', array_filter(['personal_id' => $esAdmin ? $profesional->id : null])) }}" class="mt-4">
                                @csrf
                                <x-boton :disabled="$enEspera->isEmpty()">Llamar al siguiente</x-boton>
                            </form>
                        @endif
                    </div>
                </section>

                <section class="lg:col-span-3">
                    <h2 class="mb-2 font-semibold text-slate-800">En espera ({{ $enEspera->count() }})</h2>
                    <x-tabla :columnas="['Turno', 'Paciente', 'Llegó', '']">
                        @forelse ($enEspera as $turno)
                            <tr>
                                <td class="px-4 py-2 font-mono font-semibold">{{ $turno->numero }}</td>
                                <td class="px-4 py-2">{{ $turno->cita->paciente->nombre_completo }}</td>
                                <td class="px-4 py-2 text-slate-600">{{ $turno->created_at->format('H:i') }}</td>
                                <td class="px-4 py-2">
                                    @if ($turno->cita->prioridad)
                                        <span class="rounded bg-amber-100 px-2 py-0.5 text-xs text-amber-800">{{ $turno->cita->prioridad->etiqueta() }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Nadie en espera.</td></tr>
                        @endforelse
                    </x-tabla>

                    @if ($terminados->isNotEmpty())
                        <h2 class="mb-2 mt-6 font-semibold text-slate-800">Últimos terminados</h2>
                        <x-tabla :columnas="['Turno', 'Paciente', 'Estado']">
                            @foreach ($terminados as $turno)
                                <tr>
                                    <td class="px-4 py-2 font-mono">{{ $turno->numero }}</td>
                                    <td class="px-4 py-2">{{ $turno->cita->paciente->nombre_completo }}</td>
                                    <td class="px-4 py-2">@include('citas::partes.estado-turno', ['estado' => $turno->estado])</td>
                                </tr>
                            @endforeach
                        </x-tabla>
                    @endif
                </section>
            </div>
        @endif
    </div>
</x-layouts.app>
