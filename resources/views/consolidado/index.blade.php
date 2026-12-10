<x-layouts.app titulo="Consolidado">
    <x-encabezado titulo="Consolidado" :subtitulo="$ambito->etiqueta().'. Cifras que envían los centros, sumadas. Solo números: ningún dato de pacientes.'" />

    <form method="GET" action="{{ route('consolidado.index') }}" class="mb-6 flex flex-wrap items-end gap-4 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
        <x-filtro-ambito :ambito="$ambito" :departamentos="$departamentos" />
        <div class="min-w-56">
            <x-seleccion nombre="periodo" etiqueta="Mes" :opciones="$meses" :valor="$mes" />
        </div>
        <x-boton>Ver</x-boton>
    </form>

    @if ($consolidables === [])
        <p class="text-slate-600">No hay reportes consolidables: activa los módulos Historia Clínica o Farmacia en SALUD_MODULOS del central.</p>
    @else
        @foreach (collect($consolidables)->groupBy('grupo') as $grupo => $reportes)
            <h2 class="mt-6 text-sm font-semibold uppercase tracking-wide text-slate-500">{{ $grupo }}</h2>
            <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($reportes as $reporte)
                    <a href="{{ route('consolidado.show', ['reporte' => $reporte['clave'], 'periodo' => $periodos[$reporte['clave']]] + $ambito->parametros()) }}"
                       class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm transition hover:border-teal-500">
                        <h3 class="font-semibold text-slate-800">{{ $reporte['nombre'] }}</h3>
                        <p class="mt-1 text-sm text-slate-600">{{ $reporte['descripcion'] }}</p>
                    </a>
                @endforeach
            </div>
        @endforeach

        <h2 class="mb-2 mt-8 font-semibold text-slate-800">¿Qué centros enviaron sus cifras?</h2>
        <p class="mb-3 text-sm text-slate-600">{{ $meses[$mes] }} (los reportes semanales: la última semana completa). La fecha es la del último cálculo del centro.</p>
        <x-tabla :columnas="['Centro', 'Municipio', ...array_column($consolidables, 'nombre')]">
            @forelse ($centros as $centro)
                <tr>
                    <td class="px-4 py-2">{{ $centro->nombre }} <span class="text-xs text-slate-500">{{ $centro->codigo }}</span></td>
                    <td class="px-4 py-2 text-slate-600">{{ $centro->municipio }}</td>
                    @foreach ($consolidables as $clave => $reporte)
                        @php($cifra = $recibidas->get($centro->id)?->get($clave))
                        <td class="px-4 py-2 {{ $cifra ? 'text-teal-700' : 'text-amber-700' }}">
                            {{ $cifra ? '✓ '.$cifra->generado_en->format('d/m H:i') : 'Sin datos' }}
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ 2 + count($consolidables) }}" class="px-4 py-3 text-slate-500">No hay centros activos en este ámbito.</td></tr>
            @endforelse
        </x-tabla>
    @endif
</x-layouts.app>
