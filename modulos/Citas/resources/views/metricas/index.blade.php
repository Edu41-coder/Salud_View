<x-layouts.app titulo="Indicadores">
    <x-encabezado titulo="Indicadores del centro" subtitulo="Fichas, espera, inasistencias y satisfacción. Solo cifras: ningún dato de pacientes." />

    <form method="GET" action="{{ route('citas.metricas.index') }}" class="mb-6 flex flex-wrap items-end gap-4 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
        @if ($centros)
            <div class="min-w-64">
                <x-seleccion nombre="centro" etiqueta="Centro" :opciones="$centros" :valor="$centro?->id" vacio="Elige un centro…" />
            </div>
        @endif
        <x-campo nombre="desde" etiqueta="Desde" tipo="date" :valor="$desde->toDateString()" />
        <x-campo nombre="hasta" etiqueta="Hasta" tipo="date" :valor="$hasta->toDateString()" />
        <x-boton>Ver</x-boton>
        @if ($datos)
            <x-boton variante="secundario" :href="route('citas.metricas.csv', array_filter(['centro' => $centros ? $centro->id : null, 'desde' => $desde->toDateString(), 'hasta' => $hasta->toDateString()]))">Descargar para Excel (CSV)</x-boton>
        @endif
    </form>

    @if (! $datos)
        <p class="text-sm text-slate-600">Elige un centro para ver sus indicadores.</p>
    @else
        @php
            $t = $datos['total'];
            $minutos = fn ($m) => $m === null ? '—' : $m.' min';
            $porcentaje = fn ($p) => $p === null ? '—' : number_format($p, 1, ',', '.').' %';
            $tarjetas = [
                ['Fichas emitidas', number_format($t['emitidos'], 0, ',', '.'), $t['atendidos'].' atendidas'],
                ['Espera mediana', $minutos($t['espera_mediana']), '9 de cada 10 esperan hasta '.$minutos($t['espera_p90'])],
                ['Inasistencia a reservas', $porcentaje($t['tasa_inasistencia']), $t['inasistencias'].' de '.$t['reservas'].' reservas'],
                ['Satisfacción', $porcentaje($t['satisfechos']), $t['encuestas'].' respuestas («bien» o «muy bien»)'],
            ];
        @endphp

        <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($tarjetas as [$titulo, $valor, $nota])
                <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm text-slate-500">{{ $titulo }}</p>
                    <p class="mt-1 text-3xl font-semibold text-slate-800">{{ $valor }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $nota }}</p>
                </div>
            @endforeach
        </div>

        <div class="mb-6 grid gap-4 lg:grid-cols-3">
            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 font-semibold text-slate-800">Por canal</h2>
                @forelse ($datos['canales'] as $canal => $cantidad)
                    <div class="flex justify-between border-b border-slate-100 py-1 text-sm"><span>{{ $canal }}</span><span class="font-medium">{{ $cantidad }}</span></div>
                @empty
                    <p class="text-sm text-slate-500">Sin fichas en el periodo.</p>
                @endforelse
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 font-semibold text-slate-800">Por servicio</h2>
                @forelse ($datos['servicios'] as $s)
                    <div class="flex justify-between border-b border-slate-100 py-1 text-sm">
                        <span>{{ $s['servicio'] }}</span><span class="font-medium">{{ $s['emitidos'] }} · {{ $minutos($s['espera_mediana']) }}</span>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Sin fichas en el periodo.</p>
                @endforelse
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 font-semibold text-slate-800">Encuesta</h2>
                @foreach (\Modulos\Citas\Models\Encuesta::RESPUESTAS as $puntaje => $texto)
                    <div class="flex justify-between border-b border-slate-100 py-1 text-sm"><span>{{ $texto }}</span><span class="font-medium">{{ $datos['encuestas']['por_puntaje'][$puntaje] }}</span></div>
                @endforeach
            </div>
        </div>

        <x-tabla :columnas="['Fecha', 'Emitidas', 'Atendidas', 'No se presentaron', 'Espera mediana', 'Espera p90', 'Reservas', 'Inasistencias', 'Encuestas']">
            @forelse ($datos['dias'] as $d)
                <tr>
                    <td class="px-4 py-2 text-sm">{{ \Carbon\Carbon::parse($d['fecha'])->locale('es')->isoFormat('ddd D/MM') }}</td>
                    <td class="px-4 py-2 text-sm">{{ $d['emitidos'] }}</td>
                    <td class="px-4 py-2 text-sm">{{ $d['atendidos'] }}</td>
                    <td class="px-4 py-2 text-sm">{{ $d['ausentes'] }}</td>
                    <td class="px-4 py-2 text-sm">{{ $minutos($d['espera_mediana']) }}</td>
                    <td class="px-4 py-2 text-sm">{{ $minutos($d['espera_p90']) }}</td>
                    <td class="px-4 py-2 text-sm">{{ $d['reservas'] }}</td>
                    <td class="px-4 py-2 text-sm">{{ $d['inasistencias'] }}</td>
                    <td class="px-4 py-2 text-sm">{{ $d['encuestas'] }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="px-4 py-6 text-center text-sm text-slate-500">Sin datos en este periodo.</td></tr>
            @endforelse
        </x-tabla>
        <p class="mt-3 text-xs text-slate-500">Espera: desde que se emite la ficha hasta el primer llamado del consultorio. Inasistencia: reservas anticipadas (en línea, por teléfono) de días pasados a las que la persona no vino.</p>
    @endif
</x-layouts.app>
