@props(['nombre', 'etiqueta', 'marcado' => false])
<div>
    {{-- El hidden envía 0 cuando la casilla está desmarcada. --}}
    <input type="hidden" name="{{ $nombre }}" value="0">
    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
        <input type="checkbox" name="{{ $nombre }}" value="1" @checked(old($nombre, $marcado))
               {{ $attributes->merge(['class' => 'h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500']) }}>
        {{ $etiqueta }}
    </label>
    @error($nombre)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
