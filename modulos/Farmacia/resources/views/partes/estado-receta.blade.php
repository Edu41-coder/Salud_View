@php
    $clases = match ($estado) {
        \Modulos\Farmacia\Enums\EstadoReceta::Pendiente => 'bg-amber-100 text-amber-800',
        \Modulos\Farmacia\Enums\EstadoReceta::Parcial => 'bg-sky-100 text-sky-800',
        \Modulos\Farmacia\Enums\EstadoReceta::Completa => 'bg-emerald-100 text-emerald-800',
        \Modulos\Farmacia\Enums\EstadoReceta::Cerrada => 'bg-slate-200 text-slate-700',
    };
@endphp
<span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $clases }}">{{ $estado->etiqueta() }}</span>
