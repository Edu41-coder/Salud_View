<x-layouts.app :titulo="'Odontología · '.$paciente->nombre_completo">
    <x-encabezado :titulo="'Odontología · '.$paciente->nombre_completo"
                  :subtitulo="$paciente->documento.' · '.$paciente->edad.' años · '.$paciente->sexo->etiqueta()">
        @if ($puedeRegistrar)
            <x-boton :href="route('odontologia.atenciones.create', $paciente)">Nueva atención</x-boton>
        @endif
    </x-encabezado>

    <section class="mb-8 rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="mb-3 font-semibold text-slate-800">Odontograma actual {{ $atenciones->isNotEmpty() ? '· '.$atenciones->first()->fecha->format('d/m/Y') : '' }}</h2>
        @if ($atenciones->isEmpty())
            <p class="text-sm text-slate-500">Sin atenciones odontológicas en este centro.</p>
        @else
            @include('odontologia::partes.odontograma', ['marcas' => $marcas, 'editable' => false])
            <div class="mt-4">@include('odontologia::partes.indices', ['atencion' => $atenciones->first()])</div>
        @endif
    </section>

    <h2 class="mb-2 font-semibold text-slate-800">Atenciones</h2>
    <x-tabla :columnas="['Fecha', 'Odontólogo', 'Procedimientos', 'CPO-D', 'ceo-d']">
        @forelse ($atenciones as $a)
            <tr>
                <td class="px-4 py-2 whitespace-nowrap"><a href="{{ route('odontologia.atenciones.show', $a) }}" class="text-teal-700 hover:underline">{{ $a->fecha->format('d/m/Y H:i') }}</a></td>
                <td class="px-4 py-2 text-slate-600">{{ $a->personal->nombre_completo }}</td>
                <td class="px-4 py-2 text-slate-600">{{ $a->procedimientos->map(fn ($p) => $p->tipo->etiqueta().($p->pieza ? ' '.$p->pieza : ''))->implode(', ') ?: '—' }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $a->cpod() }}</td>
                <td class="px-4 py-2 tabular-nums">{{ $a->ceod() }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Sin atenciones.</td></tr>
        @endforelse
    </x-tabla>

    <p class="mt-6"><a href="{{ route('odontologia.inicio') }}" class="text-sm text-teal-700 hover:underline">← Buscar otro paciente</a></p>
</x-layouts.app>
