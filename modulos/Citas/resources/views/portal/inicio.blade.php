@extends('citas::portal.layout')

@section('contenido')
    <h1 class="text-2xl font-semibold text-slate-800">Saca tu ficha sin hacer fila</h1>
    <p class="mt-2 text-sm text-slate-600">Escribe tu carnet de identidad y tu fecha de nacimiento. Si es la primera vez, te pediremos unos datos más.</p>

    <form method="POST" action="{{ route('citas.portal.identificar') }}" class="mt-6 space-y-5 rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
        @csrf
        <div class="grid grid-cols-3 gap-3">
            <div class="col-span-2">
                <x-campo nombre="ci" etiqueta="Carnet de identidad" inputmode="numeric" autocomplete="off" required />
            </div>
            <x-campo nombre="ci_complemento" etiqueta="Complemento" maxlength="2" autocomplete="off" ayuda="Si tiene (ej. 1B)" />
        </div>
        <x-campo nombre="fecha_nacimiento" etiqueta="Fecha de nacimiento" tipo="date" required />

        <div>
            <label for="campo-captcha" class="block text-sm font-medium text-slate-700">{{ $pregunta }}</label>
            <input id="campo-captcha" name="captcha" inputmode="numeric" autocomplete="off" required maxlength="5"
                   class="mt-1 block w-32 rounded-md border px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500 {{ $errors->has('captcha') ? 'border-red-400' : 'border-slate-300' }}">
            <p class="mt-1 text-xs text-slate-500">Escribe el resultado con números. Así sabemos que no eres un programa automático.</p>
            @error('captcha')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Campo trampa: oculto para las personas. --}}
        <div class="hidden" aria-hidden="true">
            <label for="campo-sitio_web">No llenar</label>
            <input id="campo-sitio_web" name="sitio_web" tabindex="-1" autocomplete="off">
        </div>

        <x-boton class="w-full justify-center py-3 text-base">Continuar</x-boton>
    </form>

    <p class="mt-6 text-sm text-slate-600">Para menores de edad usa el carnet del niño o niña. Si no tiene carnet, saca la ficha en la ventanilla de tu centro.</p>
@endsection
