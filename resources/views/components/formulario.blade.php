@props(['accion', 'metodo' => 'POST', 'cancelar'])
<form method="POST" action="{{ $accion }}" class="max-w-3xl space-y-5 rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
    @csrf
    @if (strtoupper($metodo) !== 'POST')
        @method($metodo)
    @endif

    {{ $slot }}

    <div class="flex gap-2 border-t border-slate-100 pt-5">
        <x-boton>Guardar</x-boton>
        <x-boton :href="$cancelar" variante="secundario">Cancelar</x-boton>
    </div>
</form>
