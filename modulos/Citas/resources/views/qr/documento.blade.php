<x-layouts.app titulo="Verificar con el carnet">
    <x-encabezado titulo="Verificar con el carnet" subtitulo="La cita todavía no llegó a este centro (falta sincronizar). Se puede verificar igual, sin internet.">
        <x-boton :href="route('citas.qr.index')" variante="secundario">← Otro QR</x-boton>
    </x-encabezado>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Cita del QR</p>
            @include('citas::qr.partes-cita', ['datos' => $datos])
        </section>

        <form method="POST" action="{{ route('citas.qr.validar') }}" class="space-y-4 rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            @csrf
            <input type="hidden" name="codigo" value="{{ $codigo }}">
            <div @class(['rounded-md px-4 py-3 text-sm', 'border border-red-200 bg-red-50 text-red-800' => $error, 'border border-amber-200 bg-amber-50 text-amber-900' => ! $error])>
                {{ $mensaje }}
            </div>
            <x-campo nombre="documento" etiqueta="CI del carnet físico (con complemento, si tiene)" autofocus required
                     placeholder="7845123-1B" autocomplete="off" />
            <x-boton>Verificar</x-boton>
        </form>
    </div>
</x-layouts.app>
