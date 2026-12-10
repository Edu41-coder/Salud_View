<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receta · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A5; margin: 12mm; }
        @media print { .no-imprimir { display: none !important; } body { background: #fff; } }
    </style>
</head>
<body class="bg-slate-100 text-slate-900">
    <div class="no-imprimir mx-auto flex max-w-2xl justify-end gap-2 px-4 py-4">
        <button type="button" onclick="window.print()" class="rounded-md bg-teal-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-teal-700">Imprimir</button>
        <a href="{{ route('historia.consultas.show', $consulta) }}" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700">Volver</a>
    </div>

    <main class="mx-auto max-w-2xl bg-white p-8 shadow-sm print:max-w-none print:p-0 print:shadow-none">
        <header class="border-b border-slate-300 pb-3 text-center">
            <p class="text-lg font-semibold">{{ $consulta->centro->nombre }}</p>
            <p class="text-sm text-slate-600">{{ $consulta->centro->direccion }} · {{ $consulta->centro->municipio }}</p>
            <p class="mt-2 text-base font-semibold uppercase tracking-wide">Receta médica</p>
        </header>

        <dl class="mt-4 grid grid-cols-2 gap-2 text-sm">
            <div class="col-span-2"><dt class="inline font-semibold">Paciente:</dt> <dd class="inline">{{ $consulta->paciente->nombre_completo }}</dd></div>
            <div><dt class="inline font-semibold">Documento:</dt> <dd class="inline">{{ $consulta->paciente->documento }}</dd></div>
            <div><dt class="inline font-semibold">Edad:</dt> <dd class="inline">{{ $consulta->paciente->edad }} años</dd></div>
            <div><dt class="inline font-semibold">Fecha:</dt> <dd class="inline">{{ $consulta->receta->emitida_en->format('d/m/Y') }}</dd></div>
        </dl>

        <p class="mt-5 text-2xl font-semibold">Rp.</p>
        <ol class="mt-2 list-decimal space-y-3 pl-6">
            @foreach ($consulta->receta->items as $item)
                <li>
                    <p class="font-medium">{{ $item->medicamento }}@if ($item->cantidad) <span class="font-normal">— cantidad: {{ $item->cantidad }}</span>@endif</p>
                    @if ($item->indicaciones)
                        <p class="text-sm text-slate-700">{{ $item->indicaciones }}</p>
                    @endif
                </li>
            @endforeach
        </ol>

        <footer class="mt-16 text-center text-sm">
            <p class="mx-auto w-64 border-t border-slate-400 pt-1">{{ $consulta->personal->nombre_completo }}</p>
            @if ($consulta->personal->matricula_profesional)
                <p class="text-slate-600">Matrícula {{ $consulta->personal->matricula_profesional }}</p>
            @endif
            <p class="text-slate-600">Firma y sello</p>
        </footer>
    </main>
</body>
</html>
