# Manual de referencia y contrarreferencia — Salud View

Para médicos y enfermería que refieren pacientes a otro establecimiento o que los reciben. Entra a **Referencias** desde el inicio. Tu cuenta tiene que tener el rol **médico** o **enfermería** y estar vinculada a tu ficha de **Personal** activa en el centro.

El módulo solo aparece si el centro lo tiene activo (`referencias` en la configuración) y necesita la **clave de la red** instalada.

## Qué viaja y quién lo ve

- Viaja **solo la hoja de referencia** y su **contrarreferencia**, cifradas. La historia clínica del paciente no sale del centro.
- Solo la ven el **centro que refiere** y el **centro de destino**. Otros centros, y los administradores, no.
- La hoja llega al destino cuando **los dos centros sincronizan** con el servidor central. En una emergencia, **imprime la hoja** y que viaje con el paciente; no esperes a la sincronización.

## Referir a un paciente

1. Abre la historia clínica del paciente y pulsa **Referir** (o, en **Referencias**, busca al paciente).
2. **Destino**:
   - **Establecimiento de la red**: un centro u hospital que usa Salud View. La hoja le llega por el sistema.
   - **Establecimiento fuera de la red**: escribe su nombre. La hoja se imprime y se entrega en papel.
3. **Servicio o especialidad** y **Prioridad** (emergencia, urgente o programada).
4. **Motivo** (obligatorio), **resumen clínico**, **diagnóstico presuntivo** con su código CIE-10, **tratamiento inicial** y **signos vitales**.
5. Marca el **consentimiento**: el paciente (o su responsable) acepta ser referido y que la hoja se envíe al destino. Sin consentimiento no se envía.
6. **Enviar referencia** y luego **Imprimir hoja** para el paciente.

**Anular referencia**: solo el centro que la envió y solo antes de que el destino registre la llegada del paciente.

## Recibir a un paciente referido

En **Referencias → Recibidas de otros centros** aparecen las referencias dirigidas a tu centro.

1. Cuando el paciente llega, abre su referencia y pulsa **El paciente llegó**.
2. Al terminar la atención, escribe la **contrarreferencia**: diagnóstico (con CIE-10), atención recibida e **indicaciones para el centro de origen**. **Guardar contrarreferencia**.

La contrarreferencia vuelve al centro de origen con la sincronización. Se escribe una sola vez.

## Destino fuera de la red

Si referiste a un establecimiento que no usa Salud View y el paciente vuelve con la contrarreferencia en papel, abre la referencia en **Enviadas por este centro** y regístrala en **Registrar la contrarreferencia en papel**.

## Estados

**Enviada** (todavía no llegó) → **Recibida** (el paciente llegó al destino) → **Respondida** (tiene contrarreferencia). **Anulada** si el origen la anuló.

## Reporte

**Reportes → Referencia y contrarreferencia**: referencias enviadas (por prioridad y por destino, cuántas llegaron y cuántas volvieron con respuesta) y recibidas. Solo cifras, en pantalla y CSV para Excel.
