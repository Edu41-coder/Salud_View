@props(['nombre', 'etiqueta', 'tipo' => 'text', 'valor' => null, 'ayuda' => null])
@php($id = 'campo-'.str_replace(['[', ']'], '-', $nombre))
<div>
    <label for="{{ $id }}" class="block text-sm font-medium text-slate-700">{{ $etiqueta }}</label>
    <input id="{{ $id }}" name="{{ $nombre }}" type="{{ $tipo }}"
           @if ($tipo !== 'password') value="{{ old($nombre, $valor) }}" @endif
           {{ $attributes->class([
               'mt-1 block w-full rounded-md border px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500',
               'border-red-400' => $errors->has($nombre),
               'border-slate-300' => ! $errors->has($nombre),
           ]) }}>
    @if ($ayuda)
        <p class="mt-1 text-xs text-slate-500">{{ $ayuda }}</p>
    @endif
    @error($nombre)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
