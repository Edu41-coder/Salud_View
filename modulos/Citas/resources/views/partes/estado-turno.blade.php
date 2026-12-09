@php
    $color = match ($estado) {
        \Modulos\Citas\Enums\EstadoTurno::EnEspera => 'bg-sky-100 text-sky-800',
        \Modulos\Citas\Enums\EstadoTurno::Llamado, \Modulos\Citas\Enums\EstadoTurno::EnAtencion => 'bg-amber-100 text-amber-800',
        \Modulos\Citas\Enums\EstadoTurno::Atendido => 'bg-emerald-100 text-emerald-800',
        default => 'bg-slate-200 text-slate-600',
    };
@endphp
<span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $color }}">{{ $estado->etiqueta() }}</span>
