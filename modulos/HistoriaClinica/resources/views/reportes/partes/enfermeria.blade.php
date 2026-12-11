{{-- Cifras de la atención de enfermería (de un centro o sumadas). Variable: $datos. --}}
@use('Modulos\HistoriaClinica\Enums\ProcedimientoEnfermeria')
@php($t = $datos['totales'] ?? ['nuevas' => 0, 'repetidas' => 0, 'total' => 0, 'con_receta' => 0])
<div class="mb-6 grid gap-4 sm:grid-cols-4">
    @include('historia::reportes.partes.tarjeta', ['titulo' => 'Atenciones', 'valor' => $t['total'] ?? 0])
    @include('historia::reportes.partes.tarjeta', ['titulo' => 'Nuevas', 'valor' => $t['nuevas'] ?? 0])
    @include('historia::reportes.partes.tarjeta', ['titulo' => 'Repetidas', 'valor' => $t['repetidas'] ?? 0])
    @include('historia::reportes.partes.tarjeta', ['titulo' => 'Con medicamentos de farmacia', 'valor' => $t['con_receta'] ?? 0])
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <section class="lg:col-span-2">
        <h2 class="mb-2 font-semibold text-slate-800">Por grupo de edad y sexo</h2>
        @include('historia::reportes.partes.matriz-produccion', ['nuevas' => $datos['nuevas'] ?? [], 'repetidas' => $datos['repetidas'] ?? [], 'total' => $t['total'] ?? 0])
    </section>
    <section>
        <h2 class="mb-2 font-semibold text-slate-800">Procedimientos</h2>
        <x-tabla :columnas="['Procedimiento', 'Cantidad']">
            @foreach (ProcedimientoEnfermeria::cases() as $p)
                @php($n = $datos['procedimientos'][$p->value] ?? 0)
                <tr class="{{ $n ? '' : 'text-slate-400' }}"><td class="px-4 py-2">{{ $p->etiqueta() }}</td><td class="px-4 py-2 tabular-nums">{{ $n }}</td></tr>
            @endforeach
        </x-tabla>
        <p class="mt-2 text-xs text-slate-500">Una atención puede tener varios procedimientos.</p>
    </section>
</div>
