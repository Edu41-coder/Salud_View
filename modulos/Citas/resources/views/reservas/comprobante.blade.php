{{-- Comprobante de cita: QR firmado y código corto. Sin nombre ni CI del paciente. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Comprobante de cita</title>
    <style>
        @page { size: 80mm auto; margin: 3mm; }
        body { font-family: ui-sans-serif, system-ui, 'Segoe UI', Arial, sans-serif; max-width: 72mm; margin: 0 auto; text-align: center; color: #000; }
        h1 { font-size: 15px; margin: 4px 0; }
        .qr svg { width: 52mm; height: 52mm; }
        .qr svg .qr-dark { fill: #000; }
        .codigo { font-family: ui-monospace, Consolas, monospace; font-size: 22px; font-weight: bold; letter-spacing: 2px; }
        .dato { font-size: 14px; margin: 2px 0; }
        .grande { font-size: 18px; font-weight: bold; }
        .nota { font-size: 11px; margin-top: 10px; border-top: 1px dashed #000; padding-top: 6px; }
        .boton { margin-top: 16px; padding: 8px 16px; font-size: 14px; }
        @media print { .boton { display: none; } }
    </style>
</head>
<body>
    <h1>{{ $cita->centro->nombre }}</h1>
    <p class="dato">Cita de {{ $cita->cupo->servicio->nombre }}</p>
    <p class="grande">{{ ucfirst($cita->cupo->fecha->locale('es')->isoFormat('dddd D [de] MMMM')) }}</p>
    <p class="grande">{{ substr($cita->cupo->hora, 0, 5) }}</p>
    <p class="dato">{{ $cita->cupo->consultorio->nombre }} · {{ $cita->cupo->personal->nombre_completo }}</p>
    <div class="qr">{!! $svg !!}</div>
    <p class="dato">Si el QR no se puede leer, dicte este código:</p>
    <p class="codigo">{{ $cita->codigo_corto }}</p>
    <p class="nota">
        Llegue 15 minutos antes con este comprobante (impreso o en el celular)<br>
        y su <strong>carnet de identidad</strong>.<br>
        El QR solo vale para usted y para ese día.
    </p>
    <button class="boton" onclick="window.print()">Imprimir</button>
</body>
</html>
