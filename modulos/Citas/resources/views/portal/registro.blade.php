@extends('citas::portal.layout')

@section('titulo', 'Registro')

@section('contenido')
    <h1 class="text-2xl font-semibold text-slate-800">Completa tu registro</h1>
    <p class="mt-2 text-sm text-slate-600">
        No encontramos tus datos (carnet terminado en {{ $finCarnet }}). Si ya te atendiste en un centro, revisa tu fecha de nacimiento
        <a href="{{ route('citas.portal.inicio') }}" class="text-teal-700 underline">volviendo atrás</a>. Si es tu primera vez, completa estos datos tal como están en tu carnet.
    </p>

    <form method="POST" action="{{ route('citas.portal.registrar') }}" class="mt-6 space-y-5 rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
        @csrf
        <x-campo nombre="nombres" etiqueta="Nombres" autocomplete="given-name" required />
        <x-campo nombre="apellido_paterno" etiqueta="Apellido paterno" autocomplete="family-name" />
        <x-campo nombre="apellido_materno" etiqueta="Apellido materno" />
        <x-seleccion nombre="ci_expedido" etiqueta="Carnet expedido en" :opciones="$departamentos" vacio="Elige…" required />
        <x-seleccion nombre="sexo" etiqueta="Sexo" :opciones="$sexos" vacio="Elige…" required />
        <x-seleccion nombre="idioma" etiqueta="Idioma en el que prefieres que te atiendan" :opciones="$idiomas" valor="es" required />
        <x-campo nombre="celular" etiqueta="Celular (opcional)" inputmode="numeric" maxlength="8" autocomplete="tel" ayuda="8 dígitos." />
        <x-casilla nombre="acepta_avisos" etiqueta="Quiero recibir avisos de mis fichas por SMS o WhatsApp en este celular." />
        <div>
            <x-casilla nombre="acepto" etiqueta="Acepto que el sistema de salud use estos datos para mi atención." />
            @error('acepto')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <x-boton class="w-full justify-center py-3 text-base">Continuar</x-boton>
    </form>
@endsection
