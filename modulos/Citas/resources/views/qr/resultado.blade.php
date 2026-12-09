@php($cita = $qr->cita)
<x-layouts.app titulo="Cita válida">
    <x-encabezado titulo="Cita válida" subtitulo="Compara el nombre y el CI con el carnet físico antes de confirmar.">
        <x-boton :href="route('citas.qr.index')" variante="secundario">← Otro QR</x-boton>
    </x-encabezado>

    @include('citas::partes.errores')

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-lg border-2 border-emerald-400 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">✓ Firma correcta</p>
            <p class="mt-2 text-2xl font-semibold text-slate-800">{{ $cita->paciente->nombre_completo }}</p>
            <p class="text-lg text-slate-700">{{ $cita->paciente->documento }}</p>
            <p class="text-sm text-slate-500">{{ $cita->paciente->edad }} años</p>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            @include('citas::qr.partes-cita', ['datos' => $qr->datos])
            <dl class="mt-1 grid grid-cols-2 gap-x-4 gap-y-1 text-sm">
                <dt class="text-slate-500">Servicio</dt><dd>{{ $cita->cupo->servicio->nombre }}</dd>
                <dt class="text-slate-500">Profesional</dt><dd>{{ $cita->cupo->personal->nombre_completo }}</dd>
                <dt class="text-slate-500">Consultorio</dt><dd>{{ $cita->cupo->consultorio->nombre }}</dd>
                @if ($cita->prioridad)
                    <dt class="text-slate-500">Prioridad</dt><dd>{{ $cita->prioridad->etiqueta() }}</dd>
                @endif
            </dl>

            <form method="POST" action="{{ route('citas.qr.canjear') }}" class="mt-5">
                @csrf
                <input type="hidden" name="codigo" value="{{ $codigo }}">
                <x-boton>Es la misma persona: dar turno</x-boton>
            </form>
        </section>
    </div>
</x-layouts.app>
