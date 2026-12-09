<x-layouts.app titulo="Sincronización">
    <x-encabezado titulo="Sincronización de los centros"
                  subtitulo="Cada centro se conecta con su token. Los centros sin conexión siguen atendiendo y envían sus cambios al volver." />

    <x-tabla :columnas="['Centro', 'Nombre', 'Token', 'Última conexión']">
        @foreach ($centros as $centro)
            @php($token = $centro->tokens->first())
            <tr>
                <td class="px-4 py-2 font-mono">{{ $centro->codigo }}</td>
                <td class="px-4 py-2">{{ $centro->nombre }}</td>
                <td class="px-4 py-2">{{ $token ? 'Configurado' : 'Sin token' }}</td>
                <td class="px-4 py-2 text-slate-600">{{ $token?->last_used_at?->diffForHumans() ?? 'nunca' }}</td>
            </tr>
        @endforeach
    </x-tabla>
    <p class="mt-2 text-xs text-slate-500">Token de un centro: <code>php artisan salud:sync-token CS-045</code> (el anterior deja de valer).</p>

    @include('sincronizacion._conflictos')
    @include('sincronizacion._historial')
</x-layouts.app>
