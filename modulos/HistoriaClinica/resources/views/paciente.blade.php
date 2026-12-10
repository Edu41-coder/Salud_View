<x-layouts.app :titulo="'Historia · '.$paciente->nombre_completo">
    <x-encabezado :titulo="$paciente->nombre_completo"
                  :subtitulo="$paciente->documento.' · '.$paciente->edad.' años · '.$paciente->sexo->etiqueta()">
        <form method="POST" action="{{ route('historia.consultas.store', $paciente) }}">
            @csrf
            <x-boton>{{ $borradorDeHoy ? 'Continuar la consulta de hoy' : 'Nueva consulta' }}</x-boton>
        </form>
    </x-encabezado>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-1">
            @include('historia::partes.antecedentes', ['editar' => true])
        </div>

        <section class="lg:col-span-2">
            <h2 class="mb-2 font-semibold text-slate-800">Consultas en este centro</h2>
            <div class="space-y-3">
                @forelse ($consultas as $consulta)
                    @php($principal = $consulta->diagnosticos->firstWhere('principal', true))
                    <a href="{{ $consulta->estaCerrada() ? route('historia.consultas.show', $consulta) : route('historia.consultas.edit', $consulta) }}"
                       class="block rounded-lg border bg-white p-4 shadow-sm transition hover:border-teal-500 {{ $consulta->estaCerrada() ? 'border-slate-200' : 'border-amber-300' }}">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <p class="font-medium text-slate-800">
                                {{ $consulta->atendida_en->format('d/m/Y H:i') }}
                                <span class="font-normal text-slate-500">· {{ $consulta->servicio?->nombre ?? 'Consulta' }} · {{ $consulta->personal->nombre_completo }}</span>
                            </p>
                            @unless ($consulta->estaCerrada())
                                <span class="rounded bg-amber-100 px-2 py-0.5 text-xs text-amber-800">Sin cerrar</span>
                            @endunless
                        </div>
                        @if ($principal)
                            <p class="mt-1 text-sm text-slate-700"><span class="font-mono">{{ $principal->cie10_codigo }}</span> {{ $principal->cie10->descripcion }}
                                <span class="text-slate-500">({{ strtolower($principal->tipo->etiqueta()) }})</span></p>
                        @endif
                        @if (filled($consulta->motivo))
                            <p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $consulta->motivo }}</p>
                        @endif
                        @if ($consulta->receta)
                            <p class="mt-1 text-xs text-slate-500">Con receta</p>
                        @endif
                    </a>
                @empty
                    <div class="rounded-lg border border-dashed border-slate-300 p-6 text-center text-slate-500">
                        Sin consultas registradas en este centro.
                    </div>
                @endforelse
            </div>
            <div class="mt-4">{{ $consultas->links() }}</div>
        </section>
    </div>

    <p class="mt-6"><a href="{{ route('historia.inicio') }}" class="text-sm text-teal-700 hover:underline">← Buscar otro paciente</a></p>
</x-layouts.app>
