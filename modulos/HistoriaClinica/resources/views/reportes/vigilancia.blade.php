@use('App\Enums\GrupoEtario')
<x-layouts.app titulo="Vigilancia epidemiológica">
    <x-encabezado titulo="Vigilancia epidemiológica semanal" :subtitulo="$semana->etiqueta().'. Casos presuntivos y definitivos de las consultas cerradas.'" />
    @include('historia::reportes.partes.pestanas')

    <form method="GET" action="{{ route('historia.reportes.vigilancia') }}" class="mb-6 flex flex-wrap items-end gap-4 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
        <div class="min-w-80">
            <x-seleccion nombre="semana" etiqueta="Semana epidemiológica (domingo a sábado)" :opciones="$semanas" :valor="$semana->clave()" />
        </div>
        <x-boton>Ver</x-boton>
        <x-boton variante="secundario" :href="route('historia.reportes.vigilancia', ['semana' => $semana->clave(), 'formato' => 'csv'])">Descargar para Excel (CSV)</x-boton>
    </form>

    <x-tabla :columnas="['Evento', ...array_map(fn ($g) => $g->etiqueta(), GrupoEtario::cases()), 'F', 'M', 'Total']">
        @foreach ($eventos as $evento)
            <tr class="{{ $evento['total'] ? '' : 'text-slate-400' }}">
                <td class="px-4 py-2">
                    <span class="{{ $evento['total'] ? 'font-medium text-slate-800' : '' }}">{{ $evento['evento'] }}</span>
                    <span class="block text-xs text-slate-400">{{ $evento['codigos'] }}</span>
                </td>
                @foreach (GrupoEtario::cases() as $grupo)
                    @php($n = array_sum($evento['matriz'][$grupo->value]))
                    <td class="px-2 py-2 text-center tabular-nums {{ $n ? 'text-slate-800' : 'text-slate-300' }}">{{ $n }}</td>
                @endforeach
                <td class="px-2 py-2 tabular-nums">{{ $evento['F'] }}</td>
                <td class="px-2 py-2 tabular-nums">{{ $evento['M'] }}</td>
                <td class="px-4 py-2 font-semibold tabular-nums">{{ $evento['total'] }}</td>
            </tr>
        @endforeach
    </x-tabla>
    <p class="mt-2 text-xs text-slate-500">Los eventos y sus códigos se configuran en modulos/HistoriaClinica/config/historia.php. Cada consulta con uno de esos diagnósticos cuenta como un caso, también las de control.</p>
</x-layouts.app>
