<x-layouts.app titulo="Registrar ausencia">
    <x-encabezado titulo="Registrar ausencia" subtitulo="Los cupos ya reservados no se cancelan solos: avisa a esos pacientes." />

    <x-formulario :accion="route('citas.bloqueos.store')" :cancelar="route('citas.bloqueos.index')">
        <x-seleccion nombre="personal_id" etiqueta="Profesional" :opciones="$profesionales" vacio="Elegir…" required />
        <div class="grid gap-4 sm:grid-cols-2">
            <x-campo nombre="desde" etiqueta="Desde" tipo="datetime-local" :valor="today()->format('Y-m-d\TH:i')" required />
            <x-campo nombre="hasta" etiqueta="Hasta" tipo="datetime-local" :valor="today()->addDay()->format('Y-m-d\TH:i')" required />
        </div>
        <x-campo nombre="motivo" etiqueta="Motivo" placeholder="Vacaciones, capacitación, licencia…" required />
    </x-formulario>
</x-layouts.app>
