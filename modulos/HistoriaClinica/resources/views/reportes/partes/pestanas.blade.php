@php
    $pestana = fn (string $ruta) => request()->routeIs($ruta)
        ? 'border-teal-600 text-teal-800'
        : 'border-transparent text-slate-600 hover:border-slate-300 hover:text-slate-900';
@endphp
<nav class="mb-6 flex flex-wrap gap-4 border-b border-slate-200 text-sm font-medium">
    <a href="{{ route('reportes.index') }}" class="-mb-px border-b-2 border-transparent px-1 pb-2 text-slate-600 hover:text-slate-900">← Reportes</a>
    @foreach ([
        'historia.reportes.produccion' => 'Producción',
        'historia.reportes.morbilidad' => 'Morbilidad',
        'historia.reportes.vigilancia' => 'Vigilancia semanal',
        'historia.reportes.programas' => 'Prenatal y crecimiento',
        'historia.reportes.enfermeria' => 'Enfermería',
    ] as $ruta => $texto)
        <a href="{{ route($ruta) }}" class="-mb-px border-b-2 px-1 pb-2 {{ $pestana($ruta) }}">{{ $texto }}</a>
    @endforeach
</nav>
