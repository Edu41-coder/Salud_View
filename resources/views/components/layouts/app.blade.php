@props(['titulo' => null])
@use('App\Support\Salud')
@use('App\Models\Centro')
@use('App\Models\CentroServicio')
@use('App\Models\Consultorio')
@use('App\Models\Paciente')
@use('App\Models\Personal')
@use('App\Models\Servicio')
@use('App\Models\User')
@use('App\Support\Reportes')
@php
    $enlace = fn (string $ruta) => request()->routeIs($ruta)
        ? 'rounded-md bg-teal-50 px-3 py-2 text-sm font-medium text-teal-800'
        : 'rounded-md px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo ? $titulo.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3">
            <div class="flex items-center gap-3">
                <a href="{{ route('inicio') }}" class="text-lg font-semibold text-teal-700">Salud View</a>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                    @if (Salud::esCentral())
                        Servidor central
                    @else
                        Centro {{ Salud::centro() }} · modo local
                    @endif
                </span>
            </div>

            @auth
                <div class="flex items-center gap-3 text-sm">
                    <span class="text-slate-600">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="rounded-md border border-slate-300 px-3 py-1 text-slate-700 hover:bg-slate-50">Salir</button>
                    </form>
                </div>
            @endauth
        </div>

        @auth
            <nav class="mx-auto flex max-w-6xl flex-wrap gap-1 px-4 pb-2">
                <a href="{{ route('inicio') }}" class="{{ $enlace('inicio') }}">Inicio</a>
                @can('viewAny', Paciente::class)
                    <a href="{{ route('pacientes.index') }}" class="{{ $enlace('pacientes.*') }}">Pacientes</a>
                @endcan
                @can('viewAny', Personal::class)
                    <a href="{{ route('personal.index') }}" class="{{ $enlace('personal.*') }}">Personal</a>
                @endcan
                @can('viewAny', Consultorio::class)
                    <a href="{{ route('consultorios.index') }}" class="{{ $enlace('consultorios.*') }}">Consultorios</a>
                @endcan
                @can('viewAny', CentroServicio::class)
                    <a href="{{ route('centro-servicios.index') }}" class="{{ $enlace('centro-servicios.*') }}">Servicios del centro</a>
                @endcan
                @can('viewAny', User::class)
                    <a href="{{ route('usuarios.index') }}" class="{{ $enlace('usuarios.*') }}">Usuarios</a>
                @endcan
                @can('viewAny', Centro::class)
                    <a href="{{ route('admin.centros.index') }}" class="{{ $enlace('admin.centros.*') }}">Centros</a>
                @endcan
                @can('viewAny', Servicio::class)
                    <a href="{{ route('admin.servicios.index') }}" class="{{ $enlace('admin.servicios.*') }}">Catálogo de servicios</a>
                @endcan
                @if (app(Reportes::class)->para(auth()->user()))
                    <a href="{{ route('reportes.index') }}" class="{{ $enlace('reportes.*') }}">Reportes</a>
                @endif
                @if (Salud::esCentral())
                    @can('consolidado.ver')
                        <a href="{{ route('consolidado.index') }}" class="{{ $enlace('consolidado.*') }}">Consolidado</a>
                    @endcan
                @endif
                @can('avisos.ver')
                    <a href="{{ route('avisos.index') }}" class="{{ $enlace('avisos.*') }}">Avisos</a>
                @endcan
                @can('verSincronizacion')
                    <a href="{{ route('sincronizacion.index') }}" class="{{ $enlace('sincronizacion.*') }}">Sincronización</a>
                @endcan
            </nav>
        @endauth
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8">
        @if (session('exito'))
            <div class="mb-6 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                {{ session('exito') }}
            </div>
        @endif

        {{ $slot }}
    </main>
</body>
</html>
