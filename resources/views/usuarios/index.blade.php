<x-layouts.app titulo="Usuarios">
    <x-encabezado titulo="Usuarios" subtitulo="Cuentas para ingresar al sistema.">
        <x-boton :href="route('usuarios.create')">Nueva cuenta</x-boton>
    </x-encabezado>

    <x-tabla :columnas="['Nombre', 'Usuario', 'Roles', 'Centro', 'Estado', '']">
        @forelse ($usuarios as $cuenta)
            <tr>
                <td class="px-4 py-2">{{ $cuenta->name }}</td>
                <td class="px-4 py-2 font-mono">{{ $cuenta->usuario }}</td>
                <td class="px-4 py-2">
                    {{ $cuenta->roles->map(fn ($r) => \App\Enums\Rol::tryFrom($r->name)?->etiqueta() ?? $r->name)->join(', ') }}
                </td>
                <td class="px-4 py-2">{{ $cuenta->centro?->codigo ?? '—' }}</td>
                <td class="px-4 py-2"><x-estado :activo="$cuenta->activo" /></td>
                <td class="px-4 py-2 text-right">
                    @can('update', $cuenta)
                        <a href="{{ route('usuarios.edit', $cuenta) }}" class="text-teal-700 hover:underline">Editar</a>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Todavía no hay cuentas.</td></tr>
        @endforelse
    </x-tabla>

    <div class="mt-4">{{ $usuarios->links() }}</div>
</x-layouts.app>
