# Manual de la historia clínica (médico) — Salud View

Para médicos, odontólogos y demás profesionales que escriben la consulta. Entra a **Historia clínica** desde el inicio. Solo la ven los profesionales del centro: tu cuenta tiene que tener el rol **médico** y estar vinculada a tu ficha de **Personal** (lo hace el administrador). Enfermería tiene su propio rol y su [manual](ENFERMERIA.md).

Si el centro usa los módulos de **vacunas**, **odontología** o **referencias**, la historia del paciente muestra arriba los botones **Carnet de vacunas**, **Odontograma** y **Referir**. Ver los manuales de [vacunas](VACUNAS.md), [odontología](ODONTOLOGIA.md) y [referencias](REFERENCIAS.md).

## Registrar una consulta

Desde el consultorio: cuando el paciente está en atención, pulsa **Historia clínica ↗** (se abre en otra pestaña, así la cola sigue a la vista). O busca al paciente en **Historia clínica** por CI o por nombre.

1. **Nueva consulta** (si ya la empezaste hoy: **Continuar la consulta de hoy**).
2. **Signos vitales**: los que tomaste. El IMC se calcula solo con el peso y la talla. Si enfermería tomó hoy la **preconsulta**, sus signos ya aparecen cargados (con su nombre, la hora y su nota, en un aviso celeste); corrígelos si hace falta.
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

## Control prenatal, parto y crecimiento

En la historia de una paciente aparece la tarjeta **Control prenatal** (con los exámenes, el parto y el puerperio), y en la de un menor de 5 años, **Crecimiento** (con el puntaje Z, las gráficas de la OMS y los suplementos). Los registra normalmente enfermería, pero también puedes hacerlo tú: ver el [manual de enfermería](ENFERMERIA.md).

## Quién ve qué

- Las consultas **cerradas** las ven todos los médicos del centro; los **borradores**, solo su autor.
- Enfermería ve los antecedentes, las preconsultas, los embarazos y el crecimiento, pero **no** las consultas médicas.
- Las **atenciones de enfermería** (curaciones, inyectables, nebulizaciones… sin pasar al médico) aparecen en la historia del paciente; las ves tú y enfermería. Si hace falta, también puedes registrar una con el botón **Atención de enfermería**: ver el [manual de enfermería](ENFERMERIA.md#atención-de-enfermería).
- Ventanilla, pantalla y administración **no** ven la historia clínica.
- Cada vez que alguien abre una historia, una consulta o imprime una receta, queda anotado en la bitácora (quién y cuándo, sin el contenido).
- La historia queda en el servidor del centro: no se envía al servidor central. Al central solo van **cifras** de los reportes (cuántas consultas, por edad, sexo y diagnóstico), sin nombres ni textos.

## Reportes para el SNIS

En el menú **Reportes** (los ven los médicos, enfermería y el administrador del centro, solo con cifras):

- **Producción de consulta externa:** consultas **nuevas** (la primera del año del paciente en el centro) y **repetidas**, por grupo de edad y sexo, por servicio y por profesional.
- **Morbilidad (CIE-10):** los diagnósticos más frecuentes por grupo de edad. Por defecto cuenta el diagnóstico **principal** de cada consulta; con «Incluir diagnósticos secundarios», todos.
- **Vigilancia epidemiológica semanal:** casos de EDA, IRA, neumonía, dengue, Chagas, tuberculosis y otros eventos en la semana epidemiológica (domingo a sábado). Por defecto muestra la semana pasada, que es la que se notifica.
- **Programas materno-infantiles:** control prenatal y exámenes, partos y recién nacidos, puerperio, crecimiento del menor de 5 años con su estado nutricional y suplementos.
- **Atención de enfermería:** atenciones nuevas y repetidas por edad y sexo, y procedimientos.

Solo cuentan las consultas **cerradas**: cierra los borradores antes de sacar el informe. La edad se calcula a la fecha de la consulta. **Descargar para Excel (CSV)** baja el detalle completo para copiarlo al formulario del SNIS.

## Recuerda

- Cierra **Salir** al terminar: la historia clínica es el dato más sensible del sistema.
- Si un código CIE-10 no aparece, el catálogo instalado es el básico: pide al técnico que importe el catálogo oficial completo.
