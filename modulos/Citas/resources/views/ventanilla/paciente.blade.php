<x-layouts.app titulo="Dar ficha">
    <x-encabezado titulo="Dar ficha" subtitulo="2. Elegir el servicio y, si corresponde, la atención preferente.">
        <x-boton :href="route('citas.ventanilla.index')" variante="secundario">← Volver a la ventanilla</x-boton>
    </x-encabezado>

    @include('citas::partes.errores')

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Paciente</p>
            <p class="mt-1 text-lg font-semibold text-slate-800">{{ $paciente->nombre_completo }}</p>
            <p class="text-sm text-slate-600">{{ $paciente->documento }}</p>
            <p class="text-sm text-slate-600">{{ $paciente->edad }} años · {{ $paciente->sexo?->etiqueta() }}</p>
            <p class="mt-3 text-xs text-slate-500">Compara el nombre y el número con el carnet físico.</p>
            <div class="mt-4 border-t border-slate-100 pt-4">
                <x-boton :href="route('citas.reservas.create', $paciente)" variante="secundario">Reservar para otro día</x-boton>
            </div>
        </section>

        <form method="POST" action="{{ route('citas.ventanilla.emitir', $paciente) }}" class="space-y-5 rounded-lg border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
            @csrf
            <fieldset>
                <legend class="text-sm font-medium text-slate-700">Servicio</legend>
                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    @forelse ($servicios as $servicio)
                        @php($sinFichas = $servicio['presencial'] + $servicio['prioridad'] === 0)
                        <label @class([
                            'flex cursor-pointer items-center gap-3 rounded-md border p-3 has-[:checked]:border-teal-600 has-[:checked]:bg-teal-50',
                            'border-slate-200',
                            'opacity-50' => $sinFichas,
                        ])>
                            <input type="radio" name="servicio_id" value="{{ $servicio['id'] }}" @checked(old('servicio_id') === $servicio['id']) @disabled($sinFichas) required>
                            <span>
                                <span class="font-medium text-slate-800">{{ $servicio['prefijo'] }} · {{ $servicio['nombre'] }}</span>
                                <span class="block text-xs text-slate-500">
                                    {{ $sinFichas ? 'Sin fichas para hoy' : $servicio['presencial'].' fichas · '.$servicio['prioridad'].' de prioridad' }}
                                </span>
                            </span>
                        </label>
                    @empty
                        <p class="text-sm text-slate-500">El centro no tiene servicios activos.</p>
                    @endforelse
                </div>
                @error('servicio_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </fieldset>

            <div class="max-w-sm">
                <x-seleccion nombre="prioridad" etiqueta="Atención preferente" :opciones="$prioridades" :valor="$prioridadSugerida" vacio="Ninguna" />
                @if ($prioridadSugerida)
                    <p class="mt-1 text-xs text-amber-700">Sugerido por la edad del paciente.</p>
                @endif
            </div>

            <div class="border-t border-slate-100 pt-5">
                <x-boton>Dar ficha</x-boton>
            </div>
        </form>
    </div>
</x-layouts.app>
