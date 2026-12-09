{{-- Datos de la cita leídos del QR (sin datos personales). --}}
<dl class="grid grid-cols-2 gap-x-4 gap-y-1 text-sm">
    <dt class="text-slate-500">Fecha</dt>
    <dd>{{ \Carbon\CarbonImmutable::parse($datos->fecha)->locale('es')->isoFormat('dddd D [de] MMMM') }}</dd>
    <dt class="text-slate-500">Hora</dt>
    <dd class="font-semibold">{{ $datos->hora }}</dd>
    <dt class="text-slate-500">Centro</dt>
    <dd>{{ $datos->centro }}</dd>
</dl>
