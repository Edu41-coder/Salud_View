<x-layouts.app titulo="Vacunas">
    <x-encabezado titulo="Vacunas" subtitulo="Busca al paciente para ver su carnet o registrar una dosis" />

    <form method="GET" action="{{ route('vacunas.inicio') }}" class="mb-8 flex max-w-2xl gap-2">
        <input type="search" name="q" value="{{ $busqueda }}" autofocus placeholder="CI, código temporal o nombre y apellidos"
               class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
        <x-boton>Buscar</x-boton>
    </form>

    @if ($busqueda !== '')
        <section class="mb-8">
            <h2 class="mb-2 font-semibold text-slate-800">Pacientes encontrados</h2>
            <x-tabla :columnas="['Paciente', 'Documento', 'Edad', '']">
                @forelse ($pacientes as $paciente)
                    <tr>
                        <td class="px-4 py-2">{{ $paciente->nombre_completo }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $paciente->documento }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $paciente->edad }} años</td>
                        <td class="px-4 py-2 text-right"><a href="{{ route('vacunas.carnet', $paciente) }}" class="font-medium text-teal-700 hover:underline">Carnet</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Ningún paciente coincide. Si es nuevo, lo registra la ventanilla.</td></tr>
                @endforelse
            </x-tabla>
        </section>
    @endif

    <section>
        <h2 class="mb-1 font-semibold text-slate-800">Seguimiento: niños con dosis por aplicar ({{ $seguimiento->count() }})</h2>
        <p class="mb-3 text-sm text-slate-600">Menores de {{ intdiv((int) config('vacunas.seguimiento_meses'), 12) }} años registrados o vacunados en este centro. Rojo: atrasada (más de {{ config('vacunas.dias_gracia') }} días); ámbar: ya le toca.</p>
        <x-tabla :columnas="['Niño o niña', 'Edad', 'Dosis por aplicar', '']">
            @forelse ($seguimiento as $fila)
                <tr>
                    <td class="px-4 py-2">{{ $fila['paciente']->nombre_completo }}</td>
                    <td class="px-4 py-2 whitespace-nowrap text-slate-600">{{ $fila['paciente']->fecha_nacimiento->diffForHumans(null, true) }}</td>
                    <td class="px-4 py-2">
                        @foreach ($fila['porAplicar'] as $d)
                            <span class="mr-1 inline-block rounded px-1.5 py-0.5 text-xs {{ $d['estado'] === 'atrasada' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800' }}">{{ $d['vacuna'] }} {{ $d['etiqueta'] }}</span>
                        @endforeach
                    </td>
                    <td class="px-4 py-2 text-right"><a href="{{ route('vacunas.carnet', $fila['paciente']) }}" class="font-medium text-teal-700 hover:underline">Carnet</a></td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Ningún niño con dosis pendientes.</td></tr>
            @endforelse
        </x-tabla>
    </section>
</x-layouts.app>
