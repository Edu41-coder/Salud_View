@use('Modulos\Citas\Enums\CanalCupo')
<x-layouts.app titulo="Reservar cita">
    <x-encabezado titulo="Reservar cita" :subtitulo="$paciente->nombre_completo.' · '.$paciente->documento">
        <x-boton :href="route('citas.ventanilla.paciente', $paciente)" variante="secundario">← Volver</x-boton>
    </x-encabezado>

    @include('citas::partes.errores')

    <form method="GET" action="{{ route('citas.reservas.create', $paciente) }}" class="mb-6 grid gap-3 rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-3">
        <x-seleccion nombre="servicio_id" etiqueta="Servicio" :opciones="$servicios" :valor="$servicioId" vacio="Elegir…" />
        <x-seleccion nombre="prioridad" etiqueta="Atención preferente" :opciones="$prioridades" :valor="$prioridad" vacio="Ninguna" />
        <div class="flex items-end"><x-boton class="w-full justify-center">Ver horarios libres</x-boton></div>
    </form>

    @if ($servicioId)
        @if ($cupos->isEmpty())
            <p class="rounded-lg border border-dashed border-slate-300 p-6 text-center text-slate-500">No quedan horarios libres para este servicio en los próximos {{ config('citas.dias_agenda') }} días.</p>
        @else
            <form method="POST" action="{{ route('citas.reservas.store', $paciente) }}" class="space-y-5">
                @csrf
                <input type="hidden" name="prioridad" value="{{ $prioridad?->value }}">

                @foreach ($cupos as $fecha => $delDia)
                    <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                        <h2 class="mb-2 font-semibold text-slate-800">{{ ucfirst(\Carbon\CarbonImmutable::parse($fecha)->locale('es')->isoFormat('dddd D [de] MMMM')) }}</h2>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($delDia as $cupo)
                                <label class="cursor-pointer rounded border border-slate-200 px-2 py-1 text-sm has-[:checked]:border-teal-600 has-[:checked]:bg-teal-50"
                                       title="{{ $cupo->personal->nombre_completo }} · {{ $cupo->consultorio->nombre }}">
                                    <input type="radio" name="cupo_id" value="{{ $cupo->id }}" class="mr-1" required>
                                    <span class="font-mono">{{ substr($cupo->hora, 0, 5) }}</span>
                                    <span class="text-xs text-slate-500">{{ $cupo->personal->apellidos }}{{ $cupo->canal === CanalCupo::Prioridad ? ' · P' : '' }}</span>
                                </label>
                            @endforeach
                        </div>
                    </section>
                @endforeach

                <div class="flex flex-wrap items-end gap-4 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <x-seleccion nombre="canal_origen" etiqueta="La reserva se hace" :opciones="['telefono' => 'Por teléfono', 'ventanilla' => 'En persona']" valor="telefono" />
                    <x-boton>Reservar y ver comprobante</x-boton>
                </div>
            </form>
        @endif
    @endif
</x-layouts.app>
