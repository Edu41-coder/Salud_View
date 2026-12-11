<x-layouts.app :titulo="'Historia · '.$paciente->nombre_completo">
    <x-encabezado :titulo="$paciente->nombre_completo"
                  :subtitulo="$paciente->documento.' · '.$paciente->edad.' años · '.$paciente->sexo->etiqueta()">
        <div class="flex flex-wrap gap-2">
            @foreach ($acciones as $accion)
                <x-boton :href="$accion['url']" variante="secundario">{{ $accion['etiqueta'] }}</x-boton>
            @endforeach
            <x-boton :href="route('historia.preconsultas.create', $paciente)" variante="secundario">Preconsulta</x-boton>
            <x-boton :href="route('historia.enfermeria.create', $paciente)" variante="secundario">Atención de enfermería</x-boton>
            @if ($esMedico)
                <form method="POST" action="{{ route('historia.consultas.store', $paciente) }}">
                    @csrf
                    <x-boton>{{ $borradorDeHoy ? 'Continuar la consulta de hoy' : 'Nueva consulta' }}</x-boton>
                </form>
            @endif
        </div>
    </x-encabezado>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-1">
            @include('historia::partes.antecedentes', ['editar' => true])
            @include('historia::partes.programas')
        </div>

        <section class="lg:col-span-2">
            @if ($preconsultas->isNotEmpty())
                <h2 class="mb-2 font-semibold text-slate-800">Últimas preconsultas</h2>
                <div class="mb-6 space-y-3">
                    @foreach ($preconsultas as $pre)
                        <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                            <p class="mb-2 text-sm font-medium text-slate-800">{{ $pre->tomada_en->format('d/m/Y H:i') }}
                                <span class="font-normal text-slate-500">· {{ $pre->personal->nombre_completo }}</span></p>
                            @include('historia::partes.signos', ['consulta' => $pre])
                            @if (filled($pre->nota))
                                <p class="mt-2 text-sm text-slate-600">{{ $pre->nota }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($atencionesEnfermeria->isNotEmpty())
                <h2 class="mb-2 font-semibold text-slate-800">Atenciones de enfermería</h2>
                <div class="mb-6 space-y-2">
                    @foreach ($atencionesEnfermeria as $at)
                        <a href="{{ route('historia.enfermeria.show', $at) }}" class="block rounded-lg border border-slate-200 bg-white px-4 py-3 shadow-sm transition hover:border-teal-500">
                            <p class="text-sm font-medium text-slate-800">{{ $at->atendida_en->format('d/m/Y H:i') }}
                                <span class="font-normal text-slate-500">· {{ $at->personal->nombre_completo }}</span></p>
                            <p class="text-sm text-slate-600">{{ collect($at->tipos())->map->etiqueta()->join(', ') }}</p>
                        </a>
                    @endforeach
                </div>
            @endif

            @if ($esMedico)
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
            @else
                <p class="text-sm text-slate-500">Las consultas médicas las ven solo los médicos del centro.</p>
            @endif
        </section>
    </div>

    <p class="mt-6"><a href="{{ route('historia.inicio') }}" class="text-sm text-teal-700 hover:underline">← Buscar otro paciente</a></p>
</x-layouts.app>
