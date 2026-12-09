@use('Modulos\Citas\Enums\CanalCupo')
@use('Modulos\Citas\Enums\EstadoCupo')
@php
    $colores = [
        'online' => 'border-sky-300 bg-sky-50 text-sky-900',
        'presencial' => 'border-teal-300 bg-teal-50 text-teal-900',
        'prioridad' => 'border-amber-300 bg-amber-50 text-amber-900',
    ];
    $parametros = fn (array $cambios) => array_filter(array_merge($filtros, $cambios));
@endphp
<x-layouts.app titulo="Agenda">
    <x-encabezado titulo="Agenda del día" :subtitulo="ucfirst($fecha->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY'))">
        <x-boton :href="route('citas.agenda.index', $parametros(['fecha' => $fecha->subDay()->toDateString()]))" variante="secundario">← Anterior</x-boton>
        <x-boton :href="route('citas.agenda.index', $parametros(['fecha' => today()->toDateString()]))" variante="secundario">Hoy</x-boton>
        <x-boton :href="route('citas.agenda.index', $parametros(['fecha' => $fecha->addDay()->toDateString()]))" variante="secundario">Siguiente →</x-boton>
    </x-encabezado>

    <form method="GET" action="{{ route('citas.agenda.index') }}" class="mb-6 grid gap-3 rounded-lg border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-4">
        <x-campo nombre="fecha" etiqueta="Fecha" tipo="date" :valor="$fecha->toDateString()" />
        <x-seleccion nombre="servicio_id" etiqueta="Servicio" :opciones="$servicios" :valor="$filtros['servicio_id'] ?? null" vacio="Todos" />
        <x-seleccion nombre="personal_id" etiqueta="Profesional" :opciones="$profesionales" :valor="$filtros['personal_id'] ?? null" vacio="Todos" />
        <div class="flex items-end"><x-boton class="w-full justify-center">Ver</x-boton></div>
    </form>

    @if ($feriado)
        <div class="mb-6 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <strong>Feriado:</strong> {{ $feriado->descripcion }}. Los cupos de este día están bloqueados.
        </div>
    @endif

    @if ($total === 0)
        <div class="rounded-lg border border-dashed border-slate-300 p-6 text-center text-slate-500">
            <p>No hay cupos para este día.</p>
            <p class="mt-1 text-sm">Puede que no haya horarios ese día o que la agenda todavía no se haya generado.</p>
            @can('generar', \Modulos\Citas\Models\Cupo::class)
                <form method="POST" action="{{ route('citas.agenda.generar') }}" class="mt-4">
                    @csrf
                    <x-boton>Generar agenda de los próximos {{ config('citas.dias_agenda') }} días</x-boton>
                </form>
            @endcan
        </div>
    @else
        <div class="mb-6 grid gap-3 sm:grid-cols-3">
            @foreach (CanalCupo::cases() as $canal)
                <div class="rounded-lg border p-4 {{ $colores[$canal->value] }}">
                    <p class="text-xs font-semibold uppercase tracking-wide">{{ $canal->etiqueta() }}</p>
                    <p class="mt-1 text-2xl font-semibold">{{ $resumen[$canal->value]['libre'] }} <span class="text-sm font-normal">libres</span></p>
                    <p class="text-xs">
                        {{ $resumen[$canal->value]['reservado'] }} reservados · {{ $resumen[$canal->value]['bloqueado'] }} bloqueados
                    </p>
                </div>
            @endforeach
        </div>

        @foreach ($porProfesional as $cupos)
            @php($primero = $cupos->first())
            <section class="mb-6 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                <h2 class="font-semibold text-slate-800">{{ $primero->personal->nombre_completo }}</h2>
                <p class="mb-3 text-sm text-slate-500">{{ $primero->servicio->nombre }} · {{ $primero->consultorio->nombre }}</p>

                <div class="flex flex-wrap gap-2">
                    @foreach ($cupos as $cupo)
                        <span @class([
                            'rounded border px-2 py-1 font-mono text-xs',
                            $colores[$cupo->canal->value] => $cupo->estado !== EstadoCupo::Bloqueado,
                            'border-slate-200 bg-slate-100 text-slate-400 line-through' => $cupo->estado === EstadoCupo::Bloqueado,
                            'ring-2 ring-slate-700' => $cupo->estado === EstadoCupo::Reservado,
                        ]) title="{{ $cupo->canal->etiqueta() }} · {{ $cupo->estado->etiqueta() }}{{ $cupo->liberado_en ? ' · liberado a ventanilla' : '' }}">
                            {{ substr($cupo->hora, 0, 5) }}{{ $cupo->liberado_en ? ' ↓' : '' }}
                        </span>
                    @endforeach
                </div>
            </section>
        @endforeach

        <p class="text-xs text-slate-500">
            <span class="rounded border border-sky-300 bg-sky-50 px-1">En línea</span>
            <span class="rounded border border-teal-300 bg-teal-50 px-1">Presencial</span>
            <span class="rounded border border-amber-300 bg-amber-50 px-1">Prioridad</span>
            <span class="rounded border border-slate-200 bg-slate-100 px-1 text-slate-400 line-through">Bloqueado</span>
            · ↓ = cupo en línea que pasó a la ventanilla a la hora de corte ({{ config('citas.hora_corte') }}).
        </p>
    @endif
</x-layouts.app>
