@extends('citas::portal.layout')

@section('titulo', 'Elegir horario')

@section('contenido')
    <h1 class="text-2xl font-semibold text-slate-800">Sacar una ficha</h1>

    @if ($centros->isEmpty())
        <p class="mt-4 rounded-md border border-slate-200 bg-white p-4 text-sm text-slate-700">
            Por ahora no hay fichas en línea disponibles. Puedes sacar tu ficha en la ventanilla de tu centro de salud.
        </p>
    @else
        {{-- 1. Centro --}}
        <form method="GET" action="{{ route('citas.portal.reservar') }}" class="mt-6 rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <label for="campo-centro" class="block text-sm font-medium text-slate-700">1. Centro de salud</label>
            <select id="campo-centro" name="centro" onchange="this.form.submit()"
                    class="mt-1 block w-full rounded-md border border-slate-300 bg-white px-3 py-3 text-base shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                <option value="">Elige tu centro…</option>
                @foreach ($centros as $municipio => $lista)
                    <optgroup label="{{ $municipio }}">
                        @foreach ($lista as $c)
                            <option value="{{ $c->id }}" @selected($centro?->id === $c->id)>{{ $c->nombre }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            <noscript><x-boton class="mt-3">Ver servicios</x-boton></noscript>
        </form>

        {{-- 2. Servicio --}}
        @if ($centro)
            <div class="mt-4 rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-700">2. Servicio</p>
                @if ($servicios === [])
                    <p class="mt-2 text-sm text-slate-600">Este centro no tiene fichas en línea libres en los próximos días.</p>
                @else
                    <div class="mt-2 grid gap-2">
                        @foreach ($servicios as $id => $nombre)
                            <a href="{{ route('citas.portal.reservar', ['centro' => $centro->id, 'servicio' => $id]) }}"
                               @class([
                                   'rounded-md border px-4 py-3 text-base',
                                   'border-teal-600 bg-teal-50 font-medium text-teal-800' => $servicioId === $id,
                                   'border-slate-300 text-slate-700 hover:bg-slate-50' => $servicioId !== $id,
                               ])>{{ $nombre }}</a>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        {{-- 3. Día y hora --}}
        @if ($servicioId)
            <div class="mt-4 rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-700">3. Día y hora</p>
                @forelse ($cupos as $fecha => $delDia)
                    <details class="mt-3 rounded-md border border-slate-200" @if ($loop->first) open @endif>
                        <summary class="cursor-pointer px-4 py-3 text-base font-medium text-slate-800">
                            {{ ucfirst(\Carbon\Carbon::parse($fecha)->locale('es')->isoFormat('dddd D [de] MMMM')) }}
                            <span class="text-sm font-normal text-slate-500">· {{ $delDia->count() }} {{ $delDia->count() === 1 ? 'ficha' : 'fichas' }}</span>
                        </summary>
                        <div class="grid grid-cols-3 gap-2 px-4 pb-4 sm:grid-cols-4">
                            @foreach ($delDia as $cupo)
                                <a href="{{ route('citas.portal.confirmar', ['cupo' => $cupo->id]) }}"
                                   class="rounded-md border border-teal-600 px-2 py-2 text-center text-base font-medium text-teal-700 hover:bg-teal-50"
                                   title="{{ $cupo->personal->nombre_completo }}">{{ substr($cupo->hora, 0, 5) }}</a>
                            @endforeach
                        </div>
                    </details>
                @empty
                    <p class="mt-2 text-sm text-slate-600">Ya no quedan fichas en línea para este servicio. Prueba con otro.</p>
                @endforelse
            </div>
        @endif
    @endif

    <p class="mt-6 text-center text-sm"><a href="{{ route('citas.portal.citas') }}" class="text-teal-700 underline">Ver mis fichas</a></p>
@endsection
