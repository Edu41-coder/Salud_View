@use('Modulos\HistoriaClinica\Services\Suplementos')
@php
    $colores = [
        Suplementos::ENTREGADA => 'bg-emerald-100 text-emerald-800',
        Suplementos::TOCA => 'bg-amber-100 text-amber-800',
        Suplementos::PROXIMA => 'bg-slate-100 text-slate-600',
        Suplementos::VENCIDA => 'bg-slate-100 text-slate-400',
    ];
    $textos = [Suplementos::ENTREGADA => 'Entregada', Suplementos::TOCA => 'Le toca', Suplementos::PROXIMA => 'Próxima', Suplementos::VENCIDA => 'Ya pasó la edad'];
    $porEntregar = Suplementos::porEntregar($estado);
@endphp
<x-layouts.app :titulo="'Suplementos · '.$paciente->nombre_completo">
    <x-encabezado :titulo="'Suplementos · '.$paciente->nombre_completo"
                  :subtitulo="$paciente->documento.' · nacido el '.$paciente->fecha_nacimiento?->format('d/m/Y').' · '.$paciente->sexo->etiqueta()">
        <x-boton :href="route('historia.paciente', $paciente)" variante="secundario">Ver historia</x-boton>
    </x-encabezado>

    <p class="mb-4 max-w-3xl text-sm text-slate-600">Hierro, vitamina A y micronutrientes según el esquema cargado en el sistema. Revisa con el programa de nutrición que sea el vigente.</p>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="lg:col-span-2">
            <x-tabla :columnas="['Suplemento', 'Dosis', 'Qué se entrega', 'Desde', 'Estado']">
                @forelse ($estado as $d)
                    <tr>
                        <td class="px-4 py-2">{{ $d['esquema']->nombre }}</td>
                        <td class="px-4 py-2">{{ $d['esquema']->etiqueta }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $d['esquema']->cantidad ?? '—' }}</td>
                        <td class="px-4 py-2 whitespace-nowrap text-slate-600">{{ $d['desde']->format('d/m/Y') }}</td>
                        <td class="px-4 py-2">
                            <span class="rounded px-2 py-0.5 text-xs {{ $colores[$d['estado']] }}">{{ $textos[$d['estado']] }}</span>
                            @if ($d['entrega'])
                                <span class="block text-xs text-slate-500">{{ $d['entrega']->fecha->format('d/m/Y') }} · {{ $d['entrega']->personal->nombre_completo }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">No hay esquema de suplementos cargado: pide al técnico que lo importe (salud:suplementos).</td></tr>
                @endforelse
            </x-tabla>
        </section>

        @if ($menorDeCinco && $porEntregar !== [])
            <form method="POST" action="{{ route('historia.suplementos.store', $paciente) }}" class="space-y-4 self-start rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                @csrf
                <h2 class="font-semibold text-slate-800">Registrar entrega</h2>
                <x-seleccion nombre="dosis" etiqueta="Dosis"
                             :opciones="collect($porEntregar)->mapWithKeys(fn ($d) => [$d['esquema']->suplemento.'|'.$d['esquema']->dosis => $d['esquema']->nombre.' · '.$d['esquema']->etiqueta])->all()" />
                <x-campo nombre="fecha" etiqueta="Fecha" tipo="date" :valor="today()->toDateString()" :max="today()->toDateString()" />
                <x-boton>Registrar entrega</x-boton>
            </form>
        @elseif ($menorDeCinco)
            <p class="self-start rounded-lg border border-dashed border-slate-300 p-5 text-sm text-slate-500">Hoy no le toca ningún suplemento.</p>
        @endif
    </div>
</x-layouts.app>
