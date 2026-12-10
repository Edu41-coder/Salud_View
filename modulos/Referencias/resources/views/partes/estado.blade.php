{{-- Etiqueta del estado de una referencia (con la contrarreferencia cargada). Variable: $referencia. --}}
@php
    use Modulos\Referencias\Models\Referencia;
    [$texto, $clases] = match ($referencia->estado()) {
        Referencia::ENVIADA => ['Enviada', 'bg-sky-100 text-sky-800'],
        Referencia::RECIBIDA => ['Paciente recibido', 'bg-amber-100 text-amber-800'],
        Referencia::RESPONDIDA => ['Con contrarreferencia', 'bg-emerald-100 text-emerald-800'],
        default => ['Anulada', 'bg-slate-100 text-slate-500'],
    };
@endphp
<span class="rounded px-2 py-0.5 text-xs {{ $clases }}">{{ $texto }}</span>
