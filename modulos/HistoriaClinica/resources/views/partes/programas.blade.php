{{-- Control prenatal y crecimiento del paciente. Variables: $paciente, $embarazos (null si no aplica), $crecimiento, $menorDeCinco. --}}
@php
    use Modulos\HistoriaClinica\Enums\IndicadorOms;
    use Modulos\HistoriaClinica\Models\Embarazo;
    use Modulos\HistoriaClinica\Services\PuntajeZ;
    $enCurso = $embarazos?->first(fn (Embarazo $e) => $e->enCurso());
@endphp
@if ($embarazos !== null)
    <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-3 flex items-center justify-between gap-2">
            <h2 class="font-semibold text-slate-800">Control prenatal</h2>
            @unless ($enCurso)
                <a href="{{ route('historia.embarazos.create', $paciente) }}" class="text-sm text-teal-700 hover:underline">Captar embarazo</a>
            @endunless
        </div>
        @if ($enCurso)
            <a href="{{ route('historia.embarazos.show', $enCurso) }}" class="block rounded-md border border-teal-200 bg-teal-50 px-3 py-2 text-sm hover:border-teal-500">
                <span class="font-medium text-teal-900">En control · {{ Embarazo::semanas(max(0, $enCurso->edadGestacional(today()))) }}</span>
                <span class="block text-teal-800">FPP {{ $enCurso->fpp->format('d/m/Y') }} · {{ $enCurso->controles_count }} control(es)
                    @if ($enCurso->riesgo->value === 'alto') · <span class="font-semibold text-red-700">alto riesgo</span> @endif</span>
            </a>
        @endif
        @php($anteriores = $embarazos->reject(fn (Embarazo $e) => $e->enCurso()))
        @if ($anteriores->isNotEmpty())
            <ul class="mt-3 space-y-1 text-sm">
                @foreach ($anteriores as $embarazo)
                    <li><a href="{{ route('historia.embarazos.show', $embarazo) }}" class="text-teal-700 hover:underline">
                        FPP {{ $embarazo->fpp->format('d/m/Y') }}</a>
                        <span class="text-slate-500">· {{ $embarazo->desenlace?->etiqueta() }} · {{ $embarazo->controles_count }} control(es)</span></li>
                @endforeach
            </ul>
        @elseif (! $enCurso)
            <p class="text-sm text-slate-500">Sin embarazos registrados en este centro.</p>
        @endif
    </section>
@endif

@if ($menorDeCinco || $crecimiento)
    <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
        <div class="mb-3 flex items-center justify-between gap-2">
            <h2 class="font-semibold text-slate-800">Crecimiento</h2>
            <a href="{{ route('historia.crecimiento', $paciente) }}" class="text-sm text-teal-700 hover:underline">{{ $menorDeCinco ? 'Controles y gráficas' : 'Ver controles' }}</a>
        </div>
        @if ($crecimiento)
            @php([$texto, $nivel] = PuntajeZ::clasificar($crecimiento->edad_dias < 731 ? IndicadorOms::PesoLongitud : IndicadorOms::PesoEstatura, $crecimiento->z_peso_talla))
            <p class="text-sm text-slate-700">Último control: {{ $crecimiento->fecha->format('d/m/Y') }} ·
                {{ rtrim(rtrim((string) $crecimiento->peso, '0'), '.') }} kg · {{ rtrim(rtrim((string) $crecimiento->talla, '0'), '.') }} cm</p>
            @if ($crecimiento->z_peso_talla !== null)
                <p class="mt-1 text-sm {{ $nivel === 'normal' ? 'text-slate-600' : ($nivel === 'alerta' ? 'font-semibold text-amber-700' : 'font-semibold text-red-700') }}">Peso para la talla: {{ $texto }}</p>
            @endif
        @else
            <p class="text-sm text-slate-500">Sin controles de crecimiento en este centro.</p>
        @endif
    </section>
@endif
