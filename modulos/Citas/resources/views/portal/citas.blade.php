@extends('citas::portal.layout')
@use('Modulos\Citas\Enums\EstadoCita')

@section('titulo', 'Mis fichas')

@section('contenido')
    <h1 class="text-2xl font-semibold text-slate-800">Hola{{ $nombre ? ', '.$nombre : '' }}</h1>

    <x-boton :href="route('citas.portal.reservar')" class="mt-4 w-full justify-center py-3 text-base">Sacar una ficha</x-boton>

    <h2 class="mt-8 text-lg font-semibold text-slate-800">Mis fichas</h2>
    @forelse ($citas as $cita)
        @php($activa = in_array($cita->estado, [EstadoCita::Reservada, EstadoCita::Confirmada], true))
        <div class="mt-3 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="font-medium text-slate-800">{{ $cita->cupo->servicio->nombre }}</p>
                    <p class="text-sm text-slate-600">{{ $cita->centro->nombre }}</p>
                    <p class="mt-1 text-sm text-slate-800">
                        {{ ucfirst($cita->cupo->fecha->locale('es')->isoFormat('ddd D [de] MMM')) }}, {{ substr($cita->cupo->hora, 0, 5) }}
                    </p>
                </div>
                <span @class([
                    'shrink-0 rounded-full px-2 py-0.5 text-xs font-medium',
                    'bg-emerald-100 text-emerald-800' => $activa,
                    'bg-slate-200 text-slate-600' => ! $activa,
                ])>{{ $cita->estado->etiqueta() }}</span>
            </div>
            @if ($activa)
                <div class="mt-3 flex flex-wrap gap-2">
                    <x-boton :href="route('citas.portal.comprobante', $cita)" variante="secundario">Ver comprobante</x-boton>
                    @if ($reservas->puedeCancelar($cita))
                        <form method="POST" action="{{ route('citas.portal.cancelar', $cita) }}" onsubmit="return confirm('¿Cancelar esta ficha?')">
                            @csrf
                            <x-boton variante="peligro">Cancelar</x-boton>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    @empty
        <p class="mt-3 text-sm text-slate-600">Todavía no tienes fichas.</p>
    @endforelse
@endsection
