@props(['nombre', 'etiqueta', 'opciones' => [], 'valor' => null, 'vacio' => null])
@php
    $id = 'campo-'.$nombre;
    $actual = old($nombre, $valor instanceof \BackedEnum ? $valor->value : $valor);
@endphp
<div>
    <label for="{{ $id }}" class="block text-sm font-medium text-slate-700">{{ $etiqueta }}</label>
    <select id="{{ $id }}" name="{{ $nombre }}"
            {{ $attributes->class([
                'mt-1 block w-full rounded-md border bg-white px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-teal-500',
                'border-red-400' => $errors->has($nombre),
                'border-slate-300' => ! $errors->has($nombre),
            ]) }}>
        @if ($vacio !== null)
            <option value="">{{ $vacio }}</option>
        @endif
        @foreach ($opciones as $clave => $texto)
            <option value="{{ $clave }}" @selected((string) $actual === (string) $clave)>{{ $texto }}</option>
        @endforeach
    </select>
    @error($nombre)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
