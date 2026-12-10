@php($r = $referencia)
@php($contra = $r->contrarreferencia)
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hoja de referencia · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4; margin: 15mm; }
        @media print { .no-imprimir { display: none !important; } body { background: #fff; } }
    </style>
</head>
<body class="bg-slate-100 text-slate-900">
    <div class="no-imprimir mx-auto flex max-w-3xl justify-end gap-2 px-4 py-4">
        <button type="button" onclick="window.print()" class="rounded-md bg-teal-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-teal-700">Imprimir</button>
        <a href="{{ route('referencias.show', $r) }}" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700">Volver</a>
    </div>

    <main class="mx-auto max-w-3xl space-y-4 bg-white p-8 text-sm shadow-sm print:max-w-none print:p-0 print:shadow-none">
        <header class="border-b border-slate-300 pb-3 text-center">
            <p class="text-base font-semibold uppercase tracking-wide">Hoja de referencia</p>
            <p class="text-xs text-slate-500">N.º {{ strtoupper(substr($r->id, -8)) }} · {{ $r->fecha->format('d/m/Y H:i') }} · Prioridad: {{ $r->prioridad->etiqueta() }}</p>
        </header>

        <div class="grid grid-cols-2 gap-4">
            <div><p class="text-xs uppercase text-slate-500">Establecimiento que refiere</p><p class="font-medium">{{ $r->centro->nombre }}</p><p>{{ $r->centro->municipio }}</p></div>
            <div><p class="text-xs uppercase text-slate-500">Establecimiento de destino</p><p class="font-medium">{{ $r->nombreDestino() }}</p><p>{{ $r->servicio_destino }}</p></div>
        </div>

        <div class="border-t border-slate-200 pt-3">
            <p class="text-xs uppercase text-slate-500">Paciente</p>
            <p class="font-medium">{{ $r->paciente->nombre_completo }}</p>
            <p>{{ $r->paciente->documento }} · {{ $r->paciente->edad }} años · {{ $r->paciente->sexo->etiqueta() }} · nacido el {{ $r->paciente->fecha_nacimiento?->format('d/m/Y') }}</p>
        </div>

        <div class="space-y-2 border-t border-slate-200 pt-3">
            <p><span class="font-semibold">Motivo:</span> {{ $r->motivo }}</p>
            @if (filled($r->resumen))<p class="whitespace-pre-line"><span class="font-semibold">Resumen clínico:</span> {{ $r->resumen }}</p>@endif
            <div class="flex gap-1"><span class="font-semibold">Signos vitales:</span> @include('referencias::partes.signos', ['referencia' => $r])</div>
            <p><span class="font-semibold">Diagnóstico presuntivo:</span> {{ $r->diagnostico_codigo }} {{ $r->diagnostico }}</p>
            @if (filled($r->tratamiento))<p class="whitespace-pre-line"><span class="font-semibold">Tratamiento inicial:</span> {{ $r->tratamiento }}</p>@endif
            <p class="text-xs text-slate-600">El paciente aceptó ser referido.</p>
        </div>

        <div class="flex justify-end pt-10">
            <div class="w-72 border-t border-slate-400 pt-1 text-center text-xs">{{ $r->profesional }}<br>Firma y sello</div>
        </div>

        <section class="border-t-2 border-dashed border-slate-400 pt-4">
            <p class="text-center text-base font-semibold uppercase tracking-wide">Contrarreferencia</p>
            @if ($contra?->respondida_en)
                <div class="mt-3 space-y-2">
                    <p>{{ $contra->centro->nombre }} · {{ $contra->respondida_en->format('d/m/Y H:i') }} · {{ $contra->profesional }}</p>
                    <p><span class="font-semibold">Diagnóstico:</span> {{ $contra->diagnostico_codigo }} {{ $contra->diagnostico }}</p>
                    @if (filled($contra->resumen))<p class="whitespace-pre-line"><span class="font-semibold">Atención recibida:</span> {{ $contra->resumen }}</p>@endif
                    <p class="whitespace-pre-line"><span class="font-semibold">Indicaciones:</span> {{ $contra->indicaciones }}</p>
                </div>
            @else
                <div class="mt-3 space-y-6 text-slate-500">
                    <p>Fecha de llegada: ____________________</p>
                    <p>Diagnóstico: ____________________________________________________________</p>
                    <p>Atención recibida: ________________________________________________________</p>
                    <p>Indicaciones para el establecimiento de origen: ________________________________</p>
                    <div class="flex justify-end pt-6"><div class="w-72 border-t border-slate-400 pt-1 text-center text-xs">Firma y sello</div></div>
                </div>
            @endif
        </section>
    </main>
</body>
</html>
