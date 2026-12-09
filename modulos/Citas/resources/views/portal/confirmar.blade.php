@extends('citas::portal.layout')

@section('titulo', 'Confirmar ficha')

@section('contenido')
    <h1 class="text-2xl font-semibold text-slate-800">Confirma tu ficha</h1>

    <dl class="mt-6 space-y-3 rounded-lg border border-slate-200 bg-white p-5 text-base shadow-sm">
        <div><dt class="text-sm text-slate-500">Centro</dt><dd class="font-medium">{{ $cupo->centro->nombre }}</dd></div>
        <div><dt class="text-sm text-slate-500">Servicio</dt><dd class="font-medium">{{ $cupo->servicio->nombre }}</dd></div>
        <div><dt class="text-sm text-slate-500">Día y hora</dt>
            <dd class="font-medium">{{ ucfirst($cupo->fecha->locale('es')->isoFormat('dddd D [de] MMMM')) }}, {{ substr($cupo->hora, 0, 5) }}</dd></div>
        <div><dt class="text-sm text-slate-500">Atiende</dt><dd>{{ $cupo->personal->nombre_completo }} · {{ $cupo->consultorio->nombre }}</dd></div>
    </dl>

    <form method="POST" action="{{ route('citas.portal.guardar') }}" class="mt-6">
        @csrf
        <input type="hidden" name="cupo_id" value="{{ $cupo->id }}">
        <x-boton class="w-full justify-center py-3 text-base">Reservar esta ficha</x-boton>
    </form>
    <p class="mt-4 text-center text-sm">
        <a href="{{ route('citas.portal.reservar', ['centro' => $cupo->centro_id, 'servicio' => $cupo->servicio_id]) }}" class="text-teal-700 underline">Elegir otro horario</a>
    </p>
@endsection
