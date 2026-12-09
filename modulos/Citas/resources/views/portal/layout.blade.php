{{-- Portal del paciente: liviano, pensado para el celular, sin recursos externos. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('titulo', 'Saca tu ficha') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white print:hidden">
        <div class="mx-auto flex max-w-xl items-center justify-between px-4 py-3">
            <a href="{{ route('citas.portal.inicio') }}" class="text-lg font-semibold text-teal-700">Salud View · Fichas</a>
            @if (app(\Modulos\Citas\Services\Portal\SesionPortal::class)->activa())
                <form method="POST" action="{{ route('citas.portal.salir') }}">
                    @csrf
                    <button class="text-sm text-slate-600 underline">Salir</button>
                </form>
            @endif
        </div>
    </header>

    <main class="mx-auto max-w-xl px-4 py-6">
        @if (session('exito'))
            <div role="status" class="mb-4 rounded-md border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-800 print:hidden">{{ session('exito') }}</div>
        @endif
        @if (session('aviso'))
            <div role="status" class="mb-4 rounded-md border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 print:hidden">{{ session('aviso') }}</div>
        @endif
        @error('turno')
            <div role="alert" class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>
        @enderror

        @yield('contenido')
    </main>

    <footer class="mx-auto max-w-xl px-4 pb-8 text-center text-xs text-slate-500 print:hidden">
        Tus datos se usan solo para tu atención de salud. El QR de tu ficha no contiene tus datos personales.
    </footer>
</body>
</html>
