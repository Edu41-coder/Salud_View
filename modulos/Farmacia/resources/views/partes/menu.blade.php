@php
    $pestana = fn (string $ruta) => request()->routeIs($ruta)
        ? 'border-teal-600 text-teal-800'
        : 'border-transparent text-slate-600 hover:border-slate-300 hover:text-slate-900';
@endphp
<nav class="mb-6 flex flex-wrap gap-4 border-b border-slate-200 text-sm font-medium">
    @foreach ([
        'farmacia.inicio' => ['farmacia.inicio', 'Resumen'],
        'farmacia.recetas.index' => ['farmacia.recetas.*', 'Recetas'],
        'farmacia.existencias.index' => ['farmacia.existencias.*', 'Existencias'],
        'farmacia.ingresos.create' => ['farmacia.ingresos.*', 'Ingreso de medicamentos'],
        'farmacia.reporte' => ['farmacia.reporte', 'Movimiento mensual'],
        'farmacia.medicamentos.index' => ['farmacia.medicamentos.*', 'Catálogo'],
    ] as $ruta => [$activa, $texto])
        <a href="{{ route($ruta) }}" class="-mb-px border-b-2 px-1 pb-2 {{ $pestana($activa) }}">{{ $texto }}</a>
    @endforeach
</nav>
