@use('App\Enums\GrupoEtario')
<x-layouts.app titulo="Producción de consulta externa">
    <x-encabezado titulo="Producción de consulta externa" :subtitulo="'Consultas cerradas del '.$periodo->etiqueta().'. Nueva = primera consulta del año en el centro.'" />
    @include('historia::reportes.partes.pestanas')

    <x-periodo :periodo="$periodo" :accion="route('historia.reportes.produccion')" />

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        @include('historia::reportes.partes.tarjeta', ['titulo' => 'Consultas', 'valor' => $datos['totales']['total']])
        @include('historia::reportes.partes.tarjeta', ['titulo' => 'Nuevas', 'valor' => $datos['totales']['nuevas']])
        @include('historia::reportes.partes.tarjeta', ['titulo' => 'Repetidas', 'valor' => $datos['totales']['repetidas']])
    </div>

    <h2 class="mb-2 font-semibold text-slate-800">Por grupo de edad y sexo</h2>
    <x-tabla :columnas="['Grupo de edad', 'Nuevas F', 'Nuevas M', 'Repetidas F', 'Repetidas M', 'Total']">
        @foreach (GrupoEtario::cases() as $grupo)
            @php($n = $datos['nuevas'][$grupo->value])
            @php($r = $datos['repetidas'][$grupo->value])
            <tr>
                <td class="px-4 py-2">{{ $grupo->etiqueta() }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $n['F'] }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $n['M'] }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $r['F'] }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $r['M'] }}</td>
                <td class="px-4 py-2 font-medium tabular-nums">{{ array_sum($n) + array_sum($r) }}</td>
            </tr>
        @endforeach
        <tr class="bg-slate-50 font-semibold">
            <td class="px-4 py-2">Total</td>
            @foreach (['nuevas', 'repetidas'] as $tipo)
                @foreach (['F', 'M'] as $sexo)
                    <td class="px-4 py-2 tabular-nums">{{ array_sum(array_column($datos[$tipo], $sexo)) }}</td>
                @endforeach
            @endforeach
            <td class="px-4 py-2 tabular-nums">{{ $datos['totales']['total'] }}</td>
        </tr>
    </x-tabla>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        @foreach (['servicios' => 'Por servicio', 'profesionales' => 'Por profesional'] as $clave => $titulo)
            <section>
                <h2 class="mb-2 font-semibold text-slate-800">{{ $titulo }}</h2>
                <x-tabla :columnas="['', 'Nuevas', 'Repetidas', 'Total']">
                    @forelse ($datos[$clave] as $fila)
                        <tr>
                            <td class="px-4 py-2">{{ $fila['nombre'] }}</td>
                            <td class="px-4 py-2 tabular-nums">{{ $fila['nuevas'] }}</td>
                            <td class="px-4 py-2 tabular-nums">{{ $fila['repetidas'] }}</td>
                            <td class="px-4 py-2 font-medium tabular-nums">{{ $fila['nuevas'] + $fila['repetidas'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-3 text-slate-500">Sin consultas cerradas en el periodo.</td></tr>
                    @endforelse
                </x-tabla>
            </section>
        @endforeach
    </div>
</x-layouts.app>
