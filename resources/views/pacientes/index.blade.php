<x-layouts.app titulo="Pacientes">
    <x-encabezado titulo="Pacientes" subtitulo="Busca antes de registrar: cada paciente se registra una sola vez.">
        @can('create', \App\Models\Paciente::class)
            <x-boton :href="route('pacientes.create', preg_match('/^\d{4,10}$/', $busqueda) ? ['ci' => $busqueda] : [])">Registrar paciente</x-boton>
        @endcan
    </x-encabezado>

    <form method="GET" action="{{ route('pacientes.index') }}" class="mb-6 flex gap-2">
        <input type="search" name="q" value="{{ $busqueda }}" autofocus
               placeholder="CI, código SD-… o nombre y apellidos"
               class="w-full max-w-md rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
        <x-boton>Buscar</x-boton>
    </form>

    @if ($busqueda === '')
        <p class="mb-3 text-sm text-slate-500">Últimos pacientes registrados:</p>
    @endif

    <x-tabla :columnas="['Paciente', 'Documento', 'Edad', 'Sexo', 'Celular', '']">
        @forelse ($pacientes as $paciente)
            <tr>
                <td class="px-4 py-2">{{ $paciente->apellido_paterno }} {{ $paciente->apellido_materno }}, {{ $paciente->nombres }}</td>
                <td class="px-4 py-2 font-mono">{{ $paciente->documento }}</td>
                <td class="px-4 py-2">{{ $paciente->edad }}</td>
                <td class="px-4 py-2">{{ $paciente->sexo->value }}</td>
                <td class="px-4 py-2">{{ $paciente->celular ?? '—' }}</td>
                <td class="px-4 py-2 text-right"><a href="{{ route('pacientes.show', $paciente) }}" class="text-teal-700 hover:underline">Ver</a></td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-4 py-6 text-center text-slate-500">
                    @if ($busqueda !== '')
                        No se encontró ningún paciente con «{{ $busqueda }}».
                    @else
                        Todavía no hay pacientes registrados.
                    @endif
                </td>
            </tr>
        @endforelse
    </x-tabla>

    <div class="mt-4">{{ $pacientes->links() }}</div>
</x-layouts.app>
