{{--
    Encuesta de satisfacción para una tablet o pantalla táctil de la sala de espera.
    Anónima: no pide ni guarda nada de la persona. Funciona con la red local, sin internet.
--}}
@php
    $estilos = [
        4 => ['bg-emerald-600 hover:bg-emerald-700', 'M8 14s1.5 2 4 2 4-2 4-2'],
        3 => ['bg-lime-600 hover:bg-lime-700', 'M8.5 14.5s1.3 1 3.5 1 3.5-1 3.5-1'],
        2 => ['bg-amber-500 hover:bg-amber-600', 'M8.5 15h7'],
        1 => ['bg-red-600 hover:bg-red-700', 'M8 16s1.5-2 4-2 4 2 4 2'],
    ];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Encuesta · {{ $centro->nombre }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-screen overflow-hidden bg-slate-50 text-slate-900 antialiased">
<div x-data="{ gracias: @js((bool) session('gracias')) }" x-init="if (gracias) setTimeout(() => gracias = false, 4000)" class="flex h-full flex-col">
    <header class="bg-teal-700 px-8 py-4 text-white">
        <p class="text-xl font-semibold">{{ $centro->nombre }}</p>
    </header>

    <main class="flex flex-1 flex-col items-center justify-center gap-10 p-8">
        <h1 class="text-center text-4xl font-semibold text-slate-800">¿Cómo fue tu atención hoy?</h1>

        <form method="POST" action="{{ route('citas.encuesta.store') }}" class="grid w-full max-w-5xl grid-cols-2 gap-6 md:grid-cols-4">
            @csrf
            @foreach ($respuestas as $puntaje => $texto)
                <button name="puntaje" value="{{ $puntaje }}" x-bind:disabled="gracias"
                        class="flex flex-col items-center gap-4 rounded-2xl px-6 py-10 text-3xl font-semibold text-white shadow-lg transition disabled:opacity-40 {{ $estilos[$puntaje][0] }}">
                    <svg viewBox="0 0 24 24" class="h-24 w-24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/>
                        <circle cx="9" cy="10" r="0.8" fill="currentColor"/>
                        <circle cx="15" cy="10" r="0.8" fill="currentColor"/>
                        <path d="{{ $estilos[$puntaje][1] }}"/>
                    </svg>
                    {{ $texto }}
                </button>
            @endforeach
        </form>

        <p class="text-lg text-slate-500">Tu respuesta es anónima. Nos ayuda a mejorar.</p>
    </main>

    <div x-show="gracias" x-cloak x-transition.opacity class="fixed inset-0 flex items-center justify-center bg-teal-700/95">
        <p class="text-6xl font-semibold text-white">¡Gracias por tu respuesta!</p>
    </div>
</div>
</body>
</html>
