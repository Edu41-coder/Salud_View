@extends('citas::portal.layout')

@section('titulo', 'Comprobante')

@section('contenido')
    {{-- Sin nombre ni CI: el QR solo sirve junto con el carnet de su dueño. --}}
    <div class="rounded-lg border border-slate-200 bg-white p-5 text-center shadow-sm print:border-0 print:shadow-none">
        <p class="text-sm text-slate-500">Ficha de</p>
        <h1 class="text-xl font-semibold text-slate-800">{{ $cita->cupo->servicio->nombre }}</h1>
        <p class="text-base text-slate-700">{{ $cita->centro->nombre }}</p>
        <p class="mt-3 text-2xl font-bold text-slate-900">{{ ucfirst($cita->cupo->fecha->locale('es')->isoFormat('dddd D [de] MMMM')) }}</p>
        <p class="text-3xl font-bold text-teal-700">{{ substr($cita->cupo->hora, 0, 5) }}</p>
        <p class="mt-1 text-sm text-slate-600">{{ $cita->cupo->consultorio->nombre }} · {{ $cita->cupo->personal->nombre_completo }}</p>

        <div class="mx-auto mt-4 w-64 max-w-full [&_svg]:h-auto [&_svg]:w-full">{!! $svg !!}</div>

        <p class="mt-2 text-sm text-slate-600">Si el QR no se puede leer, dicta este código:</p>
        <p class="font-mono text-2xl font-bold tracking-widest text-slate-900">{{ $cita->codigo_corto }}</p>

        <p class="mt-4 border-t border-dashed border-slate-300 pt-3 text-sm text-slate-700">
            Llega 15 minutos antes con este comprobante (en el celular o impreso) y tu <strong>carnet de identidad</strong>.
            El QR solo vale para ti y para ese día.
        </p>
    </div>

    <div class="mt-4 grid gap-2 print:hidden" x-data="descargaImagen(@js(route('citas.portal.imagen', $cita)), @js($archivo))">
        <x-boton type="button" x-on:click="descargar" x-bind:disabled="cargando" class="justify-center py-3 text-base">
            <span x-text="cargando ? 'Preparando…' : 'Descargar imagen'">Descargar imagen</span>
        </x-boton>
        <x-boton type="button" variante="secundario" onclick="window.print()" class="justify-center py-3 text-base">Imprimir o guardar como PDF</x-boton>
        <x-boton :href="route('citas.portal.citas')" variante="secundario" class="justify-center py-3 text-base">Mis fichas</x-boton>
    </div>
@endsection
