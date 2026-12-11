@php
    use Modulos\HistoriaClinica\Enums\IndicadorOms;
    use Modulos\HistoriaClinica\Services\PuntajeZ;
    $colores = ['normal' => 'text-slate-700', 'alerta' => 'text-amber-700 font-semibold', 'grave' => 'text-red-700 font-semibold'];
    $z = fn (?float $valor) => $valor === null ? '—' : number_format($valor, 2, ',', '');
@endphp
<x-layouts.app :titulo="'Crecimiento · '.$paciente->nombre_completo">
    <x-encabezado :titulo="'Crecimiento · '.$paciente->nombre_completo"
                  :subtitulo="$paciente->documento.' · nacido el '.$paciente->fecha_nacimiento?->format('d/m/Y').' · '.$paciente->sexo->etiqueta()">
        <x-boton :href="route('historia.paciente', $paciente)" variante="secundario">Ver historia</x-boton>
    </x-encabezado>

    @unless ($conTablas)
        <p class="mb-6 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Las tablas de la OMS no están cargadas: se guardan las medidas, pero sin puntaje Z ni curvas. El administrador las importa con <code>php artisan salud:oms</code>.
        </p>
    @endunless

    @if ($ultimo)
        <dl class="mb-6 grid gap-3 sm:grid-cols-3">
            @foreach ([
                [IndicadorOms::PesoEdad, $ultimo->z_peso_edad],
                [IndicadorOms::TallaEdad, $ultimo->z_talla_edad],
                [$ultimo->edad_dias < 731 ? IndicadorOms::PesoLongitud : IndicadorOms::PesoEstatura, $ultimo->z_peso_talla],
            ] as [$indicador, $valor])
                @php([$texto, $nivel] = PuntajeZ::clasificar($indicador, $valor))
                <div class="rounded-md border border-slate-200 bg-white px-4 py-3 shadow-sm">
                    <dt class="text-xs text-slate-500">{{ $indicador->etiqueta() }} · {{ $ultimo->fecha->format('d/m/Y') }}</dt>
                    <dd class="mt-1 {{ $colores[$nivel] }}">{{ $texto }} <span class="text-sm font-normal text-slate-500">(Z {{ $z($valor) }})</span></dd>
                </div>
            @endforeach
        </dl>
    @endif

    <div class="mb-8 grid gap-6 lg:grid-cols-2">
        @foreach ($graficas as $grafica)
            @include('historia::partes.grafica-crecimiento', ['grafica' => $grafica, 'meses' => $meses])
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="lg:col-span-2">
            <h2 class="mb-2 font-semibold text-slate-800">Controles ({{ $controles->count() }})</h2>
            <x-tabla :columnas="['Fecha', 'Edad', 'Peso', 'Talla', 'Z P/E', 'Z T/E', 'Z P/T', 'Próximo', 'Responsable']">
                @forelse ($controles->reverse() as $control)
                    <tr>
                        <td class="px-4 py-2 whitespace-nowrap text-slate-600">{{ $control->fecha->format('d/m/Y') }}</td>
                        <td class="px-4 py-2 whitespace-nowrap">{{ \Modulos\HistoriaClinica\Models\ControlCrecimiento::edadTexto($control->edad_dias) }}</td>
                        <td class="px-4 py-2">{{ rtrim(rtrim((string) $control->peso, '0'), '.') }} kg</td>
                        <td class="px-4 py-2 whitespace-nowrap">{{ rtrim(rtrim((string) $control->talla, '0'), '.') }} cm <span class="text-xs text-slate-400">{{ $control->medicion === \Modulos\HistoriaClinica\Enums\Medicion::Acostado ? 'acostado' : 'de pie' }}</span></td>
                        @foreach ([[IndicadorOms::PesoEdad, $control->z_peso_edad], [IndicadorOms::TallaEdad, $control->z_talla_edad],
                                   [$control->edad_dias < 731 ? IndicadorOms::PesoLongitud : IndicadorOms::PesoEstatura, $control->z_peso_talla]] as [$indicador, $valor])
                            <td class="px-4 py-2 {{ $colores[PuntajeZ::clasificar($indicador, $valor)[1]] }}">{{ $z($valor) }}</td>
                        @endforeach
                        <td class="px-4 py-2 whitespace-nowrap text-slate-600">{{ $control->proximo_control?->format('d/m/Y') ?? '—' }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $control->personal->nombre_completo }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-6 text-center text-slate-500">Sin controles registrados en este centro.</td></tr>
                @endforelse
            </x-tabla>
        </section>

        @if ($puedeRegistrar)
            <form method="POST" action="{{ route('historia.crecimiento.store', $paciente) }}"
                  class="space-y-4 self-start rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                @csrf
                <h2 class="font-semibold text-slate-800">Nuevo control</h2>
                <x-campo nombre="fecha" etiqueta="Fecha" tipo="date" :valor="today()->toDateString()" :max="today()->toDateString()" />
                <div class="grid grid-cols-2 gap-3">
                    <x-campo nombre="peso" etiqueta="Peso (kg)" tipo="number" step="0.01" inputmode="decimal" />
                    <x-campo nombre="talla" etiqueta="Longitud/talla (cm)" tipo="number" step="0.1" inputmode="decimal" />
                </div>
                <x-seleccion nombre="medicion" etiqueta="Cómo se midió" :opciones="$mediciones"
                             :valor="$paciente->fecha_nacimiento?->diffInDays(today()) < 731 ? 'acostado' : 'de_pie'" />
                <x-campo nombre="perimetro_cefalico" etiqueta="Perímetro cefálico (cm, opcional)" tipo="number" step="0.1" inputmode="decimal" />
                <x-campo nombre="proximo_control" etiqueta="Próximo control" tipo="date" :min="today()->addDay()->toDateString()"
                         ayuda="Vacío: el sistema sugiere la fecha según la edad. Se avisa por SMS el día antes si la familia lo aceptó." />
                <div>
                    <label for="campo-observaciones" class="block text-sm font-medium text-slate-700">Observaciones</label>
                    <textarea id="campo-observaciones" name="observaciones" rows="2" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500">{{ old('observaciones') }}</textarea>
                </div>
                <x-boton>Registrar control</x-boton>
            </form>
        @endif
    </div>
</x-layouts.app>
