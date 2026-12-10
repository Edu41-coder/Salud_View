@php
    $textarea = 'mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500';
    $r = $referencia;
    $contra = $r->contrarreferencia;
    $puedeResponder = $r->anulada_en === null && ! $contra?->respondida_en
        && (($soyDestino && ! $r->esExterna()) || ($soyOrigen && $r->esExterna()));
@endphp
<x-layouts.app :titulo="'Referencia · '.$r->paciente->nombre_completo">
    <x-encabezado :titulo="'Referencia · '.$r->paciente->nombre_completo"
                  :subtitulo="$r->paciente->documento.' · '.$r->paciente->edad.' años · '.$r->paciente->sexo->etiqueta()">
        <x-boton :href="route('referencias.imprimir', $r)" variante="secundario">Imprimir hoja</x-boton>
    </x-encabezado>

    @if ($errors->any())
        <div class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="space-y-3 rounded-lg border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-slate-600">{{ $r->centro->nombre }} → <span class="font-medium text-slate-800">{{ $r->nombreDestino() }}</span>{{ $r->servicio_destino ? ' · '.$r->servicio_destino : '' }}</p>
                @include('referencias::partes.estado', ['referencia' => $r])
            </div>
            <p class="text-sm text-slate-600">{{ $r->fecha->format('d/m/Y H:i') }} · {{ $r->profesional }} ·
                <span class="{{ $r->prioridad->value === 'emergencia' ? 'font-semibold text-red-700' : '' }}">{{ $r->prioridad->etiqueta() }}</span></p>
            <div><h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Motivo</h3><p class="whitespace-pre-line text-sm">{{ $r->motivo }}</p></div>
            @if (filled($r->resumen))<div><h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Resumen clínico</h3><p class="whitespace-pre-line text-sm">{{ $r->resumen }}</p></div>@endif
            <div><h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Signos vitales</h3>@include('referencias::partes.signos', ['referencia' => $r])</div>
            @if ($r->diagnostico_codigo || filled($r->diagnostico))
                <div><h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Diagnóstico presuntivo</h3><p class="text-sm"><span class="font-mono">{{ $r->diagnostico_codigo }}</span> {{ $r->diagnostico }}</p></div>
            @endif
            @if (filled($r->tratamiento))<div><h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tratamiento inicial</h3><p class="whitespace-pre-line text-sm">{{ $r->tratamiento }}</p></div>@endif
        </section>

        <aside class="space-y-4">
            @if ($contra)
                <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="mb-2 font-semibold text-slate-800">Contrarreferencia</h2>
                    <p class="text-sm text-slate-600">Recibido el {{ $contra->recibida_en->format('d/m/Y H:i') }} en {{ $contra->centro->nombre }}</p>
                    @if ($contra->respondida_en)
                        <p class="mt-2 text-sm text-slate-600">{{ $contra->respondida_en->format('d/m/Y H:i') }} · {{ $contra->profesional }}</p>
                        @if ($contra->diagnostico_codigo || filled($contra->diagnostico))<p class="mt-2 text-sm"><span class="font-mono">{{ $contra->diagnostico_codigo }}</span> {{ $contra->diagnostico }}</p>@endif
                        @if (filled($contra->resumen))<p class="mt-2 whitespace-pre-line text-sm">{{ $contra->resumen }}</p>@endif
                        <h3 class="mt-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Indicaciones</h3>
                        <p class="whitespace-pre-line text-sm">{{ $contra->indicaciones }}</p>
                    @endif
                </section>
            @endif

            @if ($soyDestino && ! $contra && $r->anulada_en === null)
                <form method="POST" action="{{ route('referencias.recibir', $r) }}" class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                    @csrf
                    <p class="mb-3 text-sm text-slate-600">Cuando el paciente llegue, regístralo: el centro de origen verá que fue atendido.</p>
                    <x-boton>El paciente llegó</x-boton>
                </form>
            @endif

            @if ($puedeResponder)
                <form method="POST" action="{{ route('referencias.responder', $r) }}" class="space-y-3 rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                    @csrf
                    <h2 class="font-semibold text-slate-800">{{ $r->esExterna() ? 'Registrar la contrarreferencia en papel' : 'Escribir la contrarreferencia' }}</h2>
                    <div class="grid grid-cols-3 gap-2">
                        <x-campo nombre="diagnostico_codigo" etiqueta="CIE-10" />
                        <div class="col-span-2"><x-campo nombre="diagnostico" etiqueta="Diagnóstico" /></div>
                    </div>
                    <div><label for="campo-resumen" class="block text-sm font-medium text-slate-700">Atención recibida</label>
                        <textarea id="campo-resumen" name="resumen" rows="3" class="{{ $textarea }}">{{ old('resumen') }}</textarea></div>
                    <div><label for="campo-indicaciones" class="block text-sm font-medium text-slate-700">Indicaciones para el centro de origen</label>
                        <textarea id="campo-indicaciones" name="indicaciones" rows="3" class="{{ $textarea }}">{{ old('indicaciones') }}</textarea>
                        @error('indicaciones') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror</div>
                    <x-boton>Guardar contrarreferencia</x-boton>
                </form>
            @endif

            @if ($soyOrigen && ! $contra && $r->anulada_en === null)
                <form method="POST" action="{{ route('referencias.anular', $r) }}" onsubmit="return confirm('¿Anular esta referencia?')">
                    @csrf
                    <x-boton variante="peligro">Anular referencia</x-boton>
                </form>
            @endif
        </aside>
    </div>

    <p class="mt-6"><a href="{{ route('referencias.inicio') }}" class="text-sm text-teal-700 hover:underline">← Referencias</a></p>
</x-layouts.app>
