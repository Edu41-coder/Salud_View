@php
    $editando = $horario->exists;
    $hora = fn ($valor) => $valor ? substr((string) $valor, 0, 5) : null;
@endphp
<x-layouts.app :titulo="$editando ? 'Editar horario' : 'Nuevo horario'">
    <x-encabezado :titulo="$editando ? 'Editar horario' : 'Nuevo horario'" />

    @if ($profesionales === [] || $servicios === [] || $consultorios === [])
        <div class="mb-6 max-w-3xl rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Para crear un horario el centro necesita al menos un profesional activo, un servicio habilitado y un consultorio.
        </div>
    @endif

    <x-formulario :accion="$editando ? route('citas.horarios.update', $horario) : route('citas.horarios.store')"
                  :metodo="$editando ? 'PUT' : 'POST'" :cancelar="route('citas.horarios.index')">
        <x-seleccion nombre="personal_id" etiqueta="Profesional" :opciones="$profesionales" :valor="$horario->personal_id" vacio="Elegir…" required />
        <div class="grid gap-4 sm:grid-cols-2">
            <x-seleccion nombre="servicio_id" etiqueta="Servicio" :opciones="$servicios" :valor="$horario->servicio_id" vacio="Elegir…" required />
            <x-seleccion nombre="consultorio_id" etiqueta="Consultorio" :opciones="$consultorios" :valor="$horario->consultorio_id" vacio="Elegir…" required />
        </div>

        <div x-data="{
                inicio: '{{ old('hora_inicio', $hora($horario->hora_inicio)) }}',
                fin: '{{ old('hora_fin', $hora($horario->hora_fin)) }}',
                duracion: {{ (int) old('duracion_min', $horario->duracion_min) }},
                online: {{ (int) old('cupos_online', $horario->cupos_online) }},
                presencial: {{ (int) old('cupos_presencial', $horario->cupos_presencial) }},
                prioridad: {{ (int) old('cupos_prioridad', $horario->cupos_prioridad) }},
                minutos(h) { const [hh, mm] = (h || '0:0').split(':').map(Number); return hh * 60 + mm; },
                get capacidad() { return this.duracion > 0 ? Math.max(0, Math.floor((this.minutos(this.fin) - this.minutos(this.inicio)) / this.duracion)) : 0; },
                get total() { return Number(this.online) + Number(this.presencial) + Number(this.prioridad); },
             }" class="space-y-5">
            <div class="grid gap-4 sm:grid-cols-4">
                <x-seleccion nombre="dia_semana" etiqueta="Día" :opciones="$dias" :valor="$horario->dia_semana" required />
                <x-campo nombre="hora_inicio" etiqueta="Desde" tipo="time" :valor="$hora($horario->hora_inicio)" x-model="inicio" required />
                <x-campo nombre="hora_fin" etiqueta="Hasta" tipo="time" :valor="$hora($horario->hora_fin)" x-model="fin" required />
                <x-campo nombre="duracion_min" etiqueta="Minutos por atención" tipo="number" min="5" max="240" :valor="$horario->duracion_min" x-model.number="duracion" required />
            </div>

            <fieldset class="rounded-md border border-slate-200 p-4">
                <legend class="px-1 text-sm font-medium text-slate-700">Reparto de cupos por canal</legend>
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-campo nombre="cupos_online" etiqueta="En línea" tipo="number" min="0" :valor="$horario->cupos_online" x-model.number="online"
                             ayuda="Los asigna el servidor central." required />
                    <x-campo nombre="cupos_presencial" etiqueta="Presenciales" tipo="number" min="0" :valor="$horario->cupos_presencial" x-model.number="presencial"
                             ayuda="Ventanilla del centro." required />
                    <x-campo nombre="cupos_prioridad" etiqueta="Prioridad" tipo="number" min="0" :valor="$horario->cupos_prioridad" x-model.number="prioridad"
                             ayuda="Embarazadas, adultos mayores, emergencias." required />
                </div>
                <p class="mt-3 text-sm" :class="total > capacidad ? 'font-medium text-red-600' : 'text-slate-600'">
                    <span x-text="total"></span> cupos de <span x-text="capacidad"></span> atenciones posibles en ese horario.
                </p>
            </fieldset>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-campo nombre="vigente_desde" etiqueta="Vigente desde" tipo="date" :valor="$horario->vigente_desde?->format('Y-m-d')" required />
            <x-campo nombre="vigente_hasta" etiqueta="Vigente hasta" tipo="date" :valor="$horario->vigente_hasta?->format('Y-m-d')" ayuda="Vacío = sin fecha de fin." />
        </div>
    </x-formulario>

    @if ($editando)
        <form method="POST" action="{{ route('citas.horarios.destroy', $horario) }}" class="mt-4"
              onsubmit="return confirm('¿Eliminar este horario?')">
            @csrf
            @method('DELETE')
            <x-boton variante="peligro">Eliminar horario</x-boton>
        </form>
    @endif
</x-layouts.app>
