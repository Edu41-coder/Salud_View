# Manual de farmacia — Salud View

Para el responsable de farmacia (rol **farmacia**) y el administrador del centro. Entra a **Farmacia** desde el inicio. Arriba están las pestañas: **Resumen**, **Recetas**, **Existencias**, **Ingreso de medicamentos** y **Catálogo**.

## Entregar una receta

Las recetas de la historia clínica llegan solas a **Recetas** cuando el médico cierra la consulta. También llegan los medicamentos que enfermería aplica en una **atención de enfermería** (un inyectable, por ejemplo) cuando salen de la farmacia: figuran con el nombre de la enfermera o el enfermero como quien recetó.

1. Busca al paciente por CI o nombre y pulsa **Entregar**.
2. **Compara el nombre y el documento con el carnet** de quien recoge.
3. En cada medicamento, revisa **Se entrega**: el sistema propone el medicamento del catálogo que corresponde a lo recetado. Si dice «Confirma a qué medicamento del catálogo corresponde», elígelo tú. Al lado se ve cuánto **hay**.
4. Revisa la **Cantidad** (viene lo que falta entregar) y pulsa **Registrar entrega**.

El sistema saca del lote que **vence primero** y **nunca** de un lote vencido. Si no hay todo, entrega lo que haya: la receta queda como **Entrega parcial** y el paciente puede volver por el resto. Si no va a volver, **Cerrar sin completar**.

**Receta en papel** (de otro establecimiento o escrita a mano): **Recetas → Receta en papel**, busca al paciente (si no está registrado, que pase por ventanilla), escribe quién recetó, agrega los medicamentos y **Registrar y entregar**.

## Ingreso de medicamentos

Cuando llega un pedido (CEASS, compra municipal, donación): **Ingreso de medicamentos**.

1. **Documento de respaldo**: por ejemplo «Nota de remisión CEASS n.º 1234».
2. Una fila por **lote**, como figura en la nota: medicamento, número de lote, vencimiento y cantidad en la unidad de entrega (comprimidos, frascos…).
3. **Registrar ingreso**.

No se aceptan lotes ya vencidos. Si falta un medicamento en la lista, agrégalo en **Catálogo**.

## Existencias y kárdex

- **Existencias**: lo disponible (sin vencer) de cada medicamento, su mínimo, el próximo vencimiento y lo vencido que todavía no se dio de baja.
- **Kárdex** de un medicamento: sus lotes y todos los movimientos (ingresos, entregas, ajustes, bajas) con fecha, usuario y saldo. El kárdex no se puede corregir ni borrar: los errores se arreglan con un ajuste.
- **Inventario físico** (una vez al mes): en cada lote, **Conteo físico: quedan**, la cantidad contada y el motivo («Inventario mensual»).
- **Dar de baja** un lote vencido o dañado: elige **Dar de baja**, la cantidad y el motivo.

## Resumen y alertas

- Recetas del mes, cuántas se entregaron completas y unidades entregadas.
- **Bajo el stock mínimo**: hay que pedir. El mínimo de cada medicamento se fija en **Catálogo → Editar**.
- **Por vencer** (próximos 90 días): entregar esos lotes primero o avisar para redistribuirlos.
- **Vencidos, por dar de baja**: retíralos del estante y regístralos como baja.

## Movimiento mensual

**Farmacia → Movimiento mensual** (también en **Reportes**) arma el informe del mes a partir del kárdex:

- Por medicamento: **saldo inicial**, **ingresos**, **entregas**, **ajustes**, **bajas** y **saldo final**.
- **CPM** (consumo promedio mensual) y **meses de existencia**: cuántos meses alcanza el saldo con ese consumo. Menos de un mes aparece en rojo: hay que pedir.
- Recetas recibidas en el periodo y en qué estado quedaron.
- **Demanda insatisfecha:** lo recetado que no se entregó (recetas cerradas sin completar) o que sigue pendiente. Sirve para justificar el pedido.

Elige el periodo (por defecto, el mes en curso; «Mes anterior» para el informe cerrado) y usa **Descargar para Excel (CSV)**. El saldo final del informe siempre cuadra con el kárdex: si no coincide con el conteo físico, registra un **ajuste**.

## Recuerda

- Cada entrega queda con tu nombre: usa siempre tu propia cuenta y **Salir** al terminar.
- Las indicaciones de la receta son datos de salud: no las comentes fuera de la farmacia.
