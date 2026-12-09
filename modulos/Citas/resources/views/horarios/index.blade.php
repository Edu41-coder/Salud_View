<x-layouts.app titulo="Horarios de atención">
    <x-encabezado titulo="Horarios de atención" subtitulo="Plantilla semanal. De aquí se generarán los cupos de cada día.">
        <x-boton :href="route('citas.horarios.create')">Nuevo horario</x-boton>
    </x-encabezado>

    @forelse ($horarios as $dia => $delDia)
        <h2 class="mb-2 mt-6 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ \Modulos\Citas\Models\Horario::DIAS[$dia] }}</h2>
        <x-tabla :columnas="['Horas', 'Profesional', 'Servicio', 'Consultorio', 'Cupos (en línea / presencial / prioridad)', 'Vigencia', '']">
            @foreach ($delDia as $horario)
                <tr>
                    <td class="px-4 py-2 font-mono">{{ substr($horario->hora_inicio, 0, 5) }}–{{ substr($horario->hora_fin, 0, 5) }}</td>
                    <td class="px-4 py-2">{{ $horario->personal->nombre_completo }}</td>
                    <td class="px-4 py-2">{{ $horario->servicio->nombre }}</td>
                    <td class="px-4 py-2">{{ $horario->consultorio->nombre }}</td>
                    <td class="px-4 py-2">{{ $horario->cupos_online }} / {{ $horario->cupos_presencial }} / {{ $horario->cupos_prioridad }} <span class="text-slate-500">(cada {{ $horario->duracion_min }} min)</span></td>
                    <td class="px-4 py-2 text-xs">
                        Desde {{ $horario->vigente_desde->format('d/m/Y') }}
                        {{ $horario->vigente_hasta ? 'hasta '.$horario->vigente_hasta->format('d/m/Y') : '' }}
                    </td>
                    <td class="px-4 py-2 text-right"><a href="{{ route('citas.horarios.edit', $horario) }}" class="text-teal-700 hover:underline">Editar</a></td>
                </tr>
            @endforeach
        </x-tabla>
    @empty
        <p class="rounded-lg border border-dashed border-slate-300 p-6 text-center text-slate-500">
            Todavía no hay horarios. Antes de crearlos, registra el personal, los consultorios y los servicios del centro.
        </p>
    @endforelse
</x-layouts.app>
