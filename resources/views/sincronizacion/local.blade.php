<x-layouts.app titulo="Sincronización">
    <x-encabezado titulo="Sincronización con el central"
                  subtitulo="El centro atiende igual sin internet. Cuando hay conexión, envía sus cambios y recibe las citas en línea cada 2 minutos.">
        @if ($configurado)
            <form method="POST" action="{{ route('sincronizacion.sincronizar') }}">
                @csrf
                <x-boton>Sincronizar ahora</x-boton>
            </form>
        @endif
    </x-encabezado>

    @if (! $configurado)
        <div class="mb-6 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Este centro no está conectado a un servidor central: falta <code>SALUD_SYNC_URL</code> o <code>SALUD_SYNC_TOKEN</code> en <code>.env</code>.
            El token lo genera el central con <code>php artisan salud:sync-token {{ \App\Support\Salud::centro() }}</code>.
        </div>
    @endif
    @if ($sinRedClave)
        <div class="mb-6 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Falta <code>SALUD_RED_CLAVE</code>: sin ella, un mismo paciente registrado en dos centros quedará duplicado en el central.
        </div>
    @endif
    @if ($urlInsegura)
        <div class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            La dirección del central usa <code>http://</code>: el token y los datos viajarían sin cifrar. Usa <code>https://</code>.
        </div>
    @endif

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ([
            'Cambios por enviar' => $pendientes,
            'Con errores' => $conErrores->count(),
            'Último envío' => $ultimaSubida ? \Carbon\Carbon::parse($ultimaSubida)->diffForHumans() : 'nunca',
            'Última descarga' => $ultimaBajada ? \Carbon\Carbon::parse($ultimaBajada)->diffForHumans() : 'nunca',
        ] as $texto => $valor)
            <div class="rounded-lg border border-slate-200 bg-white p-3 shadow-sm">
                <p class="text-xs text-slate-500">{{ $texto }}</p>
                <p class="text-xl font-semibold text-slate-800">{{ $valor }}</p>
            </div>
        @endforeach
    </div>

    @if ($conErrores->isNotEmpty())
        <h2 class="mb-2 mt-8 font-semibold text-slate-800">Cambios con errores (se reintentan solos)</h2>
        <x-tabla :columnas="['Tabla', 'Registro', 'Intentos', 'Error', 'Próximo intento']">
            @foreach ($conErrores as $pendiente)
                <tr>
                    <td class="px-4 py-2 font-mono text-xs">{{ $pendiente->entidad }}</td>
                    <td class="px-4 py-2 font-mono text-xs">{{ $pendiente->entidad_id }}</td>
                    <td class="px-4 py-2">{{ $pendiente->intentos }}</td>
                    <td class="px-4 py-2 text-xs">{{ $pendiente->ultimo_error }}</td>
                    <td class="px-4 py-2 text-slate-600">{{ $pendiente->proximo_intento ? \Carbon\Carbon::parse($pendiente->proximo_intento)->format('H:i') : '—' }}</td>
                </tr>
            @endforeach
        </x-tabla>
    @endif

    @include('sincronizacion._conflictos')
    @include('sincronizacion._historial')
</x-layouts.app>
