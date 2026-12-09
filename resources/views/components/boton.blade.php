@props(['href' => null, 'variante' => 'primario'])
@php
    $clases = match ($variante) {
        'secundario' => 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50',
        'peligro' => 'bg-red-600 text-white hover:bg-red-700',
        default => 'bg-teal-600 text-white hover:bg-teal-700',
    };
    $clases = "inline-flex items-center rounded-md px-4 py-2 text-sm font-medium shadow-sm $clases";
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $clases]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $clases]) }}>{{ $slot }}</button>
@endif
