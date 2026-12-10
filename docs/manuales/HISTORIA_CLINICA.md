# Manual de la historia clínica (médico) — Salud View

Para médicos, odontólogos, enfermeras y demás profesionales que atienden. Entra a **Historia clínica** desde el inicio. Solo la ven los profesionales del centro: tu cuenta tiene que tener el rol **médico** y estar vinculada a tu ficha de **Personal** (lo hace el administrador).

## Registrar una consulta

Desde el consultorio: cuando el paciente está en atención, pulsa **Historia clínica ↗** (se abre en otra pestaña, así la cola sigue a la vista). O busca al paciente en **Historia clínica** por CI o por nombre.

1. **Nueva consulta** (si ya la empezaste hoy: **Continuar la consulta de hoy**).
2. **Signos vitales**: los que tomaste. El IMC se calcula solo con el peso y la talla.
3. **Motivo de consulta** (obligatorio para cerrar), **enfermedad actual** y **examen físico**.
4. **Diagnósticos (CIE-10)**: escribe el código (`J06`) o el nombre (`faringitis`) y elige de la lista. Marca cuál es el **principal** y si es **presuntivo** o **definitivo**. Hace falta al menos uno para cerrar.
5. **Plan y tratamiento** y, si corresponde, la **receta**: **+ Agregar medicamento** (nombre, concentración y forma; cantidad; indicaciones).
6. **Guardar borrador** las veces que quieras, o **Cerrar consulta** al terminar.

Las **alergias** del paciente aparecen en rojo arriba de la consulta. Se cargan en **Antecedentes → Editar**, junto con los antecedentes personales y familiares.

## Consulta cerrada

- **Cerrar** firma la consulta con tu nombre y la hora. Desde ahí **ya no se puede modificar** (Norma Técnica del Expediente Clínico).
- Si te equivocaste o falta algo: abre la consulta y **Agregar aclaración**. Lo escrito no cambia; la aclaración queda debajo con la fecha y tu nombre. Solo el autor de la consulta la aclara.
- **Imprimir receta**: hoja A5 con el centro, el paciente, los medicamentos y la línea para tu firma y sello.
- Si el centro usa el módulo de farmacia, la receta llega sola a **Farmacia → Recetas** al cerrar la consulta: el paciente no necesita llevar el papel.

## Consultas sin cerrar

Al pulsar **Finalizar atención** en el consultorio, la consulta queda vinculada a la cita. Si no escribiste nada para ese paciente, queda un borrador pendiente en **Consultas sin cerrar**: complétalo y ciérralo el mismo día. Un borrador vacío se puede **descartar**.

## Quién ve qué

- Las consultas **cerradas** las ven todos los profesionales del centro; los **borradores**, solo su autor.
- Ventanilla, pantalla y administración **no** ven la historia clínica.
- Cada vez que alguien abre una historia, una consulta o imprime una receta, queda anotado en la bitácora (quién y cuándo, sin el contenido).
- La historia queda en el servidor del centro: no se envía al servidor central. Al central solo van **cifras** de los reportes (cuántas consultas, por edad, sexo y diagnóstico), sin nombres ni textos.

## Reportes para el SNIS

En el menú **Reportes** (los ven los profesionales y el administrador del centro, solo con cifras):

- **Producción de consulta externa:** consultas **nuevas** (la primera del año del paciente en el centro) y **repetidas**, por grupo de edad y sexo, por servicio y por profesional.
- **Morbilidad (CIE-10):** los diagnósticos más frecuentes por grupo de edad. Por defecto cuenta el diagnóstico **principal** de cada consulta; con «Incluir diagnósticos secundarios», todos.
- **Vigilancia epidemiológica semanal:** casos de EDA, IRA, neumonía, dengue, Chagas, tuberculosis y otros eventos en la semana epidemiológica (domingo a sábado). Por defecto muestra la semana pasada, que es la que se notifica.

Solo cuentan las consultas **cerradas**: cierra los borradores antes de sacar el informe. La edad se calcula a la fecha de la consulta. **Descargar para Excel (CSV)** baja el detalle completo para copiarlo al formulario del SNIS.

## Recuerda

- Cierra **Salir** al terminar: la historia clínica es el dato más sensible del sistema.
- Si un código CIE-10 no aparece, el catálogo instalado es el básico: pide al técnico que importe el catálogo oficial completo.
