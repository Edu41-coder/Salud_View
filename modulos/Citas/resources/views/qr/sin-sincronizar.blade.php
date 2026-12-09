@use('App\Models\Paciente')
<x-layouts.app titulo="Cita verificada">
    <x-encabezado titulo="Cita verificada con el CI" subtitulo="La firma coincide con el CI del carnet. La cita todavía no llegó por la sincronización: completa el paciente y el servicio.">
        <x-boton :href="route('citas.qr.index')" variante="secundario">← Otro QR</x-boton>
    </x-encabezado>

    @include('citas::partes.errores')

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-lg border-2 border-emerald-400 bg-white p-5 shadow-sm">
            <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-emerald-700">✓ Firma correcta para el CI {{ $qr->documento }}</p>
            @include('citas::qr.partes-cita', ['datos' => $qr->datos])
        </section>

        <form method="POST" action="{{ route('citas.qr.canjear') }}" class="space-y-4 rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            @csrf
            <input type="hidden" name="codigo" value="{{ $codigo }}">
            <input type="hidden" name="documento" value="{{ $qr->documento }}">

            <fieldset>
                <legend class="text-sm font-medium text-slate-700">Paciente</legend>
                @forelse ($pacientes as $paciente)
                    <label class="mt-2 flex items-center gap-3 rounded-md border border-slate-200 p-3 has-[:checked]:border-teal-600 has-[:checked]:bg-teal-50">
                        <input type="radio" name="paciente_id" value="{{ $paciente->id }}" required
                               @checked($pacientes->count() === 1 || $pacienteElegido === $paciente->id)>
                        <span>{{ $paciente->nombre_completo }} · {{ $paciente->documento }}</span>
                    </label>
                @empty
                    <p class="mt-2 text-sm text-slate-600">No hay ningún paciente con ese CI en este centro.</p>
                    @can('create', Paciente::class)
                        <x-boton class="mt-2" variante="secundario" :href="route('pacientes.create', array_filter([
                            'ci' => preg_match('/^\d{4,10}$/', $qr->documento) ? $qr->documento : null,
                            'volver' => route('citas.qr.index', absolute: false),
                        ]))">+ Registrar paciente</x-boton>
                    @endcan
                @endforelse
                @error('paciente_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </fieldset>

            <x-seleccion nombre="servicio_id" etiqueta="Servicio de la cita (pregúntale al paciente)" :opciones="$servicios" vacio="Elegir…" required />

            <x-boton :disabled="$pacientes->isEmpty()">Dar turno</x-boton>
        </form>
    </div>
</x-layouts.app>
