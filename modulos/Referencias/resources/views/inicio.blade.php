<x-layouts.app titulo="Referencias">
    <x-encabezado titulo="Referencia y contrarreferencia" subtitulo="Busca al paciente para referirlo, o revisa las referencias enviadas y recibidas" />

    <form method="GET" action="{{ route('referencias.inicio') }}" class="mb-8 flex max-w-2xl gap-2">
        <input type="search" name="q" value="{{ $busqueda }}" placeholder="CI, código temporal o nombre y apellidos"
               class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
        <x-boton>Buscar</x-boton>
    </form>

    @if ($busqueda !== '')
        <section class="mb-8">
            <x-tabla :columnas="['Paciente', 'Documento', 'Edad', '']">
                @forelse ($pacientes as $paciente)
                    <tr>
                        <td class="px-4 py-2">{{ $paciente->nombre_completo }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $paciente->documento }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $paciente->edad }} años</td>
                        <td class="px-4 py-2 text-right"><a href="{{ route('referencias.create', $paciente) }}" class="font-medium text-teal-700 hover:underline">Referir</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Ningún paciente coincide.</td></tr>
                @endforelse
            </x-tabla>
        </section>
    @endif

    @foreach ([['Recibidas de otros centros', $recibidas, false], ['Enviadas por este centro', $enviadas, true]] as [$titulo, $lista, $sonEnviadas])
        <section class="mb-8">
            <h2 class="mb-2 font-semibold text-slate-800">{{ $titulo }} ({{ $lista->count() }})</h2>
            <x-tabla :columnas="['Fecha', 'Paciente', $sonEnviadas ? 'Destino' : 'Origen', 'Prioridad', 'Estado']">
                @forelse ($lista as $r)
                    <tr>
                        <td class="px-4 py-2 whitespace-nowrap text-slate-600">{{ $r->fecha->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-2"><a href="{{ route('referencias.show', $r) }}" class="text-teal-700 hover:underline">{{ $r->paciente->nombre_completo }}</a></td>
                        <td class="px-4 py-2 text-slate-600">{{ $sonEnviadas ? $r->nombreDestino() : $r->centro->nombre }}</td>
                        <td class="px-4 py-2 {{ $r->prioridad->value === 'emergencia' ? 'font-semibold text-red-700' : '' }}">{{ $r->prioridad->etiqueta() }}</td>
                        <td class="px-4 py-2">@include('referencias::partes.estado', ['referencia' => $r])</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Ninguna.</td></tr>
                @endforelse
            </x-tabla>
        </section>
    @endforeach
</x-layouts.app>
