<x-layouts.app titulo="Ingresar">
    <div class="mx-auto mt-8 max-w-sm">
        <h1 class="mb-6 text-center text-2xl font-semibold text-slate-800">Ingresar</h1>

        <form method="POST" action="{{ route('login') }}" class="space-y-5 rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            <x-campo nombre="usuario" etiqueta="Usuario" autocomplete="username" autofocus required />
            <x-campo nombre="password" etiqueta="Contraseña" tipo="password" autocomplete="current-password" required />
            <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="recordar" value="1" class="h-4 w-4 rounded border-slate-300 text-teal-600">
                Mantener la sesión iniciada
            </label>
            <x-boton class="w-full justify-center">Ingresar</x-boton>
        </form>

        <p class="mt-4 text-center text-xs text-slate-500">
            ¿Olvidaste tu contraseña? Pídele al administrador del centro que la restablezca.
        </p>
    </div>
</x-layouts.app>
