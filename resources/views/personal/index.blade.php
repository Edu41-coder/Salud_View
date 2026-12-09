<x-layouts.app titulo="Personal">
    <x-encabezado titulo="Personal del centro" subtitulo="Médicos, enfermeras y demás profesionales.">
        <x-boton :href="route('personal.create')">Nuevo profesional</x-boton>
    </x-encabezado>

    <x-tabla :columnas="['Nombre', 'CI', 'Profesión', 'Matrícula', 'Cuenta', 'Estado', '']">
        @forelse ($personal as $profesional)
            <tr>
                <td class="px-4 py-2">{{ $profesional->apellidos }}, {{ $profesional->nombres }}</td>
                <td class="px-4 py-2 font-mono">{{ $profesional->ci }}</td>
                <td class="px-4 py-2">{{ $profesional->profesion->etiqueta() }}</td>
                <td class="px-4 py-2">{{ $profesional->matricula_profesional ?? '—' }}</td>
                <td class="px-4 py-2 font-mono text-xs">{{ $profesional->usuario?->usuario ?? '—' }}</td>
                <td class="px-4 py-2"><x-estado :activo="$profesional->activo" /></td>
                <td class="px-4 py-2 text-right"><a href="{{ route('personal.edit', $profesional) }}" class="text-teal-700 hover:underline">Editar</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">Todavía no hay personal registrado.</td></tr>
        @endforelse
    </x-tabla>
</x-layouts.app>
