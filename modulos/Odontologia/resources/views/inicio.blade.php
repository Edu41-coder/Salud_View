<x-layouts.app titulo="Odontología">
    <x-encabezado titulo="Odontología" subtitulo="Busca al paciente para ver su odontograma o registrar una atención" />

    <form method="GET" action="{{ route('odontologia.inicio') }}" class="mb-8 flex max-w-2xl gap-2">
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
                        <td class="px-4 py-2 text-right"><a href="{{ route('odontologia.paciente', $paciente) }}" class="font-medium text-teal-700 hover:underline">Odontograma</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Ningún paciente coincide. Si es nuevo, lo registra la ventanilla.</td></tr>
                @endforelse
            </x-tabla>
        </section>
    @endif

    <section>
        <h2 class="mb-2 font-semibold text-slate-800">Últimas atenciones del centro</h2>
        <x-tabla :columnas="['Fecha', 'Paciente', 'Odontólogo', 'CPO-D', 'ceo-d']">
            @forelse ($recientes as $a)
                <tr>
                    <td class="px-4 py-2 whitespace-nowrap text-slate-600">{{ $a->fecha->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-2"><a href="{{ route('odontologia.atenciones.show', $a) }}" class="text-teal-700 hover:underline">{{ $a->paciente->nombre_completo }}</a></td>
                    <td class="px-4 py-2 text-slate-600">{{ $a->personal->nombre_completo }}</td>
                    <td class="px-4 py-2 tabular-nums">{{ $a->cpod() }}</td>
                    <td class="px-4 py-2 tabular-nums">{{ $a->ceod() }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Todavía no hay atenciones.</td></tr>
            @endforelse
        </x-tabla>
    </section>
</x-layouts.app>
