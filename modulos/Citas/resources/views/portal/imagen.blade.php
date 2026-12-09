{{-- Comprobante como imagen (600 × 900). Sin nombre ni CI del paciente. --}}
<svg xmlns="http://www.w3.org/2000/svg" width="600" height="900" viewBox="0 0 600 900" font-family="Segoe UI, Roboto, Arial, sans-serif" text-anchor="middle">
    <rect width="600" height="900" fill="#ffffff"/>
    <rect x="0" y="0" width="600" height="12" fill="#0f766e"/>
    <text x="300" y="70" font-size="22" fill="#64748b">Ficha de</text>
    <text x="300" y="108" font-size="32" font-weight="bold" fill="#1e293b">{{ $cita->cupo->servicio->nombre }}</text>
    <text x="300" y="145" font-size="24" fill="#334155">{{ $cita->centro->nombre }}</text>
    <text x="300" y="205" font-size="34" font-weight="bold" fill="#0f172a">{{ ucfirst($cita->cupo->fecha->locale('es')->isoFormat('dddd D [de] MMMM')) }}</text>
    <text x="300" y="262" font-size="48" font-weight="bold" fill="#0f766e">{{ substr($cita->cupo->hora, 0, 5) }}</text>
    {!! $qr !!}
    <text x="300" y="712" font-size="20" fill="#475569">Si el QR no se puede leer, dicte este código:</text>
    <text x="300" y="760" font-size="40" font-weight="bold" font-family="Consolas, monospace" letter-spacing="4" fill="#0f172a">{{ $cita->codigo_corto }}</text>
    <line x1="60" y1="795" x2="540" y2="795" stroke="#94a3b8" stroke-dasharray="6 6"/>
    <text x="300" y="830" font-size="19" fill="#334155">Llegue 15 minutos antes con este comprobante</text>
    <text x="300" y="858" font-size="19" fill="#334155">y su carnet de identidad. Solo vale para ese día.</text>
</svg>
