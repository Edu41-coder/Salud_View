@use('App\Models\Paciente')
@use('Modulos\Citas\Enums\EstadoTurno')
<x-layouts.app titulo="Ventanilla">
    <x-encabezado titulo="Ventanilla" :subtitulo="'Fichas de hoy, '.now()->locale('es')->isoFormat('dddd D [de] MMMM')">
        <x-boton :href="route('citas.qr.index')">Validar cita con QR</x-boton>
        <x-boton :href="route('citas.reservas.index')" variante="secundario">Citas reservadas</x-boton>
        <x-boton :href="route('citas.pantalla.index')" variante="secundario" target="_blank">Abrir pantalla de turnos</x-boton>
    </x-encabezado>

    @include('citas::partes.errores')
    @include('citas::partes.indicadores', ['indicadores' => $indicadores])

    <div class="grid gap-6 lg:grid-cols-5">
        <section class="lg:col-span-2">
            <h2 class="mb-2 font-semibold text-slate-800">1. Buscar al paciente</h2>
            <form method="GET" action="{{ route('citas.ventanilla.index') }}" class="mb-4 flex gap-2">
                <input type="search" name="q" value="{{ $busqueda }}" autofocus autocomplete="off"
                       placeholder="CI, código SD-… o nombre"
                       class="block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                <x-boton>Buscar</x-boton>
            </form>

            @if ($busqueda !== '')
                <div class="space-y-2">
                    @forelse ($pacientes as $paciente)
                        <a href="{{ route('citas.ventanilla.paciente', $paciente) }}"
                           class="block rounded-lg border border-slate-200 bg-white p-3 shadow-sm hover:border-teal-500">
                            <p class="font-medium text-slate-800">{{ $paciente->nombre_completo }}</p>
                            <p class="text-sm text-slate-500">{{ $paciente->documento }} · {{ $paciente->edad }} años</p>
                        </a>
                    @empty
                        <p class="rounded-lg border border-dashed border-slate-300 p-4 text-sm text-slate-500">No se encontró ningún paciente.</p>
                    @endforelse
                </div>

                @can('create', Paciente::class)
                    <div class="mt-3">
                        <x-boton variante="secundario" :href="route('pacientes.create', array_filter([
                            'ci' => preg_match('/^\d{4,10}$/', $busqueda) ? $busqueda : null,
                            'volver' => route('citas.ventanilla.index', absolute: false),
                        ]))">+ Registrar paciente nuevo</x-boton>
                    </div>
                @endcan
            @endif

            <h2 class="mb-2 mt-8 font-semibold text-slate-800">Fichas que quedan hoy</h2>
            <ul class="divide-y divide-slate-100 rounded-lg border border-slate-200 bg-white text-sm shadow-sm">
                @forelse ($servicios as $servicio)
                    <li class="flex justify-between px-4 py-2">
                        <span><span class="font-mono font-semibold">{{ $servicio['prefijo'] }}</span> · {{ $servicio['nombre'] }}</span>
                        <span class="text-slate-600">{{ $servicio['presencial'] }} <span class="text-amber-700">+ {{ $servicio['prioridad'] }} prioridad</span></span>
                    </li>
                @empty
                    <li class="px-4 py-2 text-slate-500">El centro no tiene servicios activos.</li>
                @endforelse
            </ul>
        </section>

        <section class="lg:col-span-3">
            <h2 class="mb-2 font-semibold text-slate-800">Turnos emitidos hoy</h2>
            <x-tabla :columnas="['Turno', 'Paciente', 'Consultorio', 'Estado', '']">
                @forelse ($turnos as $turno)
                    <tr>
                        <td class="px-4 py-2 font-mono font-semibold">
                            {{ $turno->numero }}
                            @if ($turno->nivel_prioridad > 0)
                                <span class="ml-1 rounded bg-amber-100 px-1 text-xs text-amber-800" title="{{ $turno->cita->prioridad?->etiqueta() }}">P</span>
                            @endif
                        </td>
                        <td class="px-4 py-2">{{ $turno->cita->paciente->nombre_completo }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $turno->consultorio->nombre }}</td>
                        <td class="px-4 py-2">@include('citas::partes.estado-turno', ['estado' => $turno->estado])</td>
                        <td class="px-4 py-2 text-right">
                            <a href="{{ route('citas.ventanilla.ticket', $turno) }}" target="_blank" class="text-teal-700 hover:underline">Ticket</a>
                            @if ($turno->estado === EstadoTurno::EnEspera)
                                <form method="POST" action="{{ route('citas.ventanilla.cancelar', $turno) }}" class="inline"
                                      onsubmit="return confirm('¿Cancelar el turno {{ $turno->numero }}? La ficha volverá a estar disponible.')">
                                    @csrf
                                    <button class="ml-2 text-red-700 hover:underline">Cancelar</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Todavía no se emitió ninguna ficha hoy.</td></tr>
                @endforelse
            </x-tabla>
        </section>
    </div>
</x-layouts.app>
