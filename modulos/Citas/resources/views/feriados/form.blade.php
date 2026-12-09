<x-layouts.app titulo="Nuevo feriado">
    <x-encabezado titulo="Nuevo feriado" />

    <x-formulario :accion="route('citas.feriados.store')" :cancelar="route('citas.feriados.index')">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-campo nombre="fecha" etiqueta="Fecha" tipo="date" required />
            <x-seleccion nombre="departamento" etiqueta="Alcance" :opciones="$departamentos" vacio="Nacional (todo el país)" />
        </div>
        <x-campo nombre="descripcion" etiqueta="Descripción" placeholder="Ej.: Feriado por elecciones" required />
    </x-formulario>
</x-layouts.app>
