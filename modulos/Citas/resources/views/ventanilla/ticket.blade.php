{{-- Ticket para impresora térmica (58 u 80 mm). Sin datos personales: solo el número. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Ticket {{ $turno->numero }}</title>
    <style>
        @page { size: 80mm auto; margin: 3mm; }
        body { font-family: ui-sans-serif, system-ui, 'Segoe UI', Arial, sans-serif; width: 72mm; margin: 0 auto; text-align: center; color: #000; }
        .centro { font-size: 13px; font-weight: bold; }
        .numero { font-size: 52px; font-weight: bold; font-family: ui-monospace, Consolas, monospace; margin: 6px 0; }
        .dato { font-size: 14px; margin: 2px 0; }
        .nota { font-size: 11px; margin-top: 10px; border-top: 1px dashed #000; padding-top: 6px; }
        .boton { margin-top: 16px; padding: 8px 16px; font-size: 14px; }
        @media print { .boton { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <p class="centro">{{ $centro->nombre }}</p>
    <p class="dato">Su turno es</p>
    <p class="numero">{{ $turno->numero }}</p>
    <p class="dato">{{ $turno->servicio->nombre }}</p>
    <p class="dato"><strong>{{ $turno->consultorio->nombre }}</strong></p>
    <p class="dato">{{ $estimacion['adelante'] }} persona(s) antes · aprox. {{ $estimacion['hora'] }}</p>
    <p class="nota">
        {{ $turno->created_at->format('d/m/Y H:i') }}<br>
        Espere a que su número aparezca en la pantalla.<br>
        Si no se presenta cuando lo llamen, perderá su turno.
    </p>
    <button class="boton" onclick="window.print()">Imprimir</button>
</body>
</html>
