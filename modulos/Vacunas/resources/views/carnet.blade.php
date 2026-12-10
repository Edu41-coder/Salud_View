@php
    use Modulos\Vacunas\Services\Carnet;
    $estilos = [
        Carnet::APLICADA => ['Aplicada', 'bg-emerald-50 border-emerald-200 text-emerald-900'],
        Carnet::TOCA => ['Ya le toca', 'bg-amber-50 border-amber-300 text-amber-900'],
        Carnet::ATRASADA => ['Atrasada', 'bg-red-50 border-red-300 text-red-900'],
        Carnet::PENDIENTE => ['Pendiente', 'bg-white border-slate-200 text-slate-600'],
        Carnet::FUERA_DE_EDAD => ['Fuera de edad', 'bg-slate-50 border-slate-200 text-slate-400'],
        Carnet::A_DEMANDA => ['A demanda', 'bg-white border-slate-200 text-slate-500'],
    ];
@endphp
<x-layouts.app :titulo="'Vacunas · '.$paciente->nombre_completo">
    <x-encabezado :titulo="'Carnet de vacunas · '.$paciente->nombre_completo"
                  :subtitulo="$paciente->documento.' · nacido el '.$paciente->fecha_nacimiento?->format('d/m/Y').' · '.$paciente->sexo->etiqueta()">
        <x-boton :href="route('vacunas.inicio')" variante="secundario">Buscar otro</x-boton>
    </x-encabezado>

    @if ($errors->any())
        <div class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="space-y-4 lg:col-span-2">
            @foreach ($carnet as $vacuna)
                <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="font-medium text-slate-800">{{ $vacuna['nombre'] }} <span class="text-sm font-normal text-slate-500">· {{ $vacuna['protege'] }}</span></p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($vacuna['dosis'] as $d)
                            @php([$texto, $clases] = $estilos[$d['estado']])
                            <div class="min-w-36 rounded-md border px-3 py-2 text-sm {{ $clases }}">
                                <p class="font-medium">{{ $d['esquema']->etiqueta }} · {{ $texto }}</p>
                                @forelse ($d['aplicadas'] as $aplicada)
                                    <p class="text-xs">{{ $aplicada->fecha->format('d/m/Y') }}{{ $aplicada->lote ? ' · lote '.$aplicada->lote : '' }}</p>
                                    <p class="text-xs opacity-75">{{ $aplicada->externa ? 'Del carnet físico' : $aplicada->centro?->nombre }}</p>
                                    @if ($aplicada->centro_id === auth()->user()->centro_id)
                                        <form method="POST" action="{{ route('vacunas.dosis.destroy', $aplicada) }}" onsubmit="return confirm('¿Anular esta dosis? Solo si se registró por error.')">
                                            @csrf @method('DELETE')
                                            <button class="text-xs text-red-700 hover:underline">Anular</button>
                                        </form>
                                    @endif
                                @empty
                                    @if ($d['programada'])
                                        <p class="text-xs">Desde el {{ $d['programada']->format('d/m/Y') }}</p>
                                    @endif
                                @endforelse
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </section>

        <form method="POST" action="{{ route('vacunas.dosis.store', $paciente) }}" class="space-y-4 self-start rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            @csrf
            <h2 class="font-semibold text-slate-800">Registrar dosis</h2>
            <x-seleccion nombre="dosis_id" etiqueta="Vacuna y dosis" :opciones="$opciones" vacio="Elige…" />
            <x-campo nombre="fecha" etiqueta="Fecha" tipo="date" :valor="today()->toDateString()" :max="today()->toDateString()" />
            <x-campo nombre="lote" etiqueta="Lote (opcional)" />
            <x-casilla nombre="externa" etiqueta="Aplicada en otro lugar (la copio del carnet físico)" />
            <x-boton>Registrar</x-boton>
            <p class="text-xs text-slate-500">Las dosis se comparten con los demás centros del municipio cuando hay internet.</p>
        </form>
    </div>
</x-layouts.app>
