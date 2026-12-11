# Manual del administrador del centro — Salud View

Para el director o responsable del centro (rol **administrador del centro**). Configura el centro, crea las cuentas y revisa los indicadores.

## Al empezar (una sola vez)

En este orden:

1. **Personal:** registra a cada profesional (médicos, enfermeras…).
2. **Consultorios:** los ambientes donde se atiende.
3. **Servicios del centro:** activa los servicios (Medicina General, Pediatría…) y la **letra del turno** de cada uno (`A`, `P`…).
4. **Citas → Horarios de atención:** para cada profesional, día y horario: minutos por atención y cuántos cupos van a cada canal:
   - **En línea:** los reservan los pacientes por internet.
   - **Presenciales:** fichas de ventanilla.
   - **Prioridad:** reservados para emergencias y atención preferente.

   Desde la hora de corte (07:00), los cupos en línea de hoy que nadie reservó pasan a la ventanilla.
5. **Usuarios:** crea una cuenta por persona (nunca cuentas compartidas) con su rol: ventanilla (admisión), médico (vinculado a su ficha de personal), enfermería (preconsulta, atención de enfermería, control prenatal y crecimiento, y la cola para enfermería en Citas; también vinculada a su ficha de personal), pantalla (TV y encuesta) o farmacia (entrega de recetas e inventario). Para usar la **historia clínica**, el profesional necesita el rol médico o enfermería **y** la cuenta vinculada a su ficha de personal activa. Enfermería no ve las consultas médicas.
6. **Citas → Agenda del día:** comprueba que haya cupos. La agenda se genera sola cada noche para los próximos 14 días; si cambiaste horarios, puedes pulsar **Generar agenda**.

## En el día a día

- **Ausencias del personal:** vacaciones, licencias o capacitaciones. Los cupos de esos días se bloquean solos (no toca los ya reservados: hay que avisar a esos pacientes).
- **Usuarios:** desactiva la cuenta de quien deja el centro (no se borra, por la bitácora).
- **Sincronización:** muestra el último envío al central, lo pendiente y los conflictos. Si no hay internet, el centro sigue funcionando y se pone al día solo.

## Indicadores del piloto

**Citas → Indicadores** muestra, para el periodo que elijas:

- Fichas emitidas y atendidas, y cuántos no se presentaron al llamado.
- **Espera mediana** (la mitad espera menos que eso) y la espera de 9 de cada 10 pacientes. La espera se mide desde que se da la ficha hasta que el consultorio la llama.
- **Inasistencia a reservas:** reservas por internet o por teléfono a las que la persona no vino.
- **Satisfacción:** respuestas de la encuesta de la sala de espera («bien» o «muy bien»).
- Por canal y por servicio.

**Descargar para Excel (CSV)** baja la tabla por día para el informe. Solo contiene cifras, ningún dato de pacientes.

La **encuesta de satisfacción** se abre en una tablet de la sala de espera (Citas → Encuesta de satisfacción, con una cuenta de rol pantalla). Es anónima: un toque por persona.

## Reportes

El menú **Reportes** reúne los informes de los módulos activos, cada uno con su periodo y su descarga para Excel (CSV). Todos son **solo cifras**, sin nombres ni documentos de pacientes:

- **Citas:** los indicadores de atención (ver arriba).
- **Consulta externa:** producción (nuevas y repetidas por edad y sexo), morbilidad CIE-10 y vigilancia epidemiológica semanal; y en **Enfermería**, las atenciones de enfermería y sus procedimientos. Ver el [manual de la historia clínica](HISTORIA_CLINICA.md#reportes-para-el-snis). El administrador ve estos reportes, pero no la historia clínica.
- **Farmacia:** movimiento mensual de medicamentos. Ver el [manual de farmacia](FARMACIA.md#movimiento-mensual).
- **Vacunas, Odontología y Referencias** (si el centro usa esos módulos): dosis aplicadas, atención odontológica con CPO-D y ceo-d, y referencias enviadas y recibidas. Ver los manuales de [vacunas](VACUNAS.md), [odontología](ODONTOLOGIA.md) y [referencias](REFERENCIAS.md).

Cada noche el centro calcula las cifras de estos reportes (solo números) y las manda al central con la sincronización, para el **consolidado municipal** que ve el responsable municipal de salud.

Los eventos de vigilancia y sus códigos CIE-10 se ajustan en `modulos/HistoriaClinica/config/historia.php` (tarea del técnico) si el SNIS del departamento usa otra lista.

## Farmacia

Si el centro usa el módulo de farmacia, el administrador también puede entrar a **Farmacia** (ver el [manual de farmacia](FARMACIA.md)). Al empezar: revisa el **Catálogo**, fija el **stock mínimo** de los medicamentos que más se usan y registra el saldo inicial con un **Ingreso de medicamentos** (documento: «Inventario inicial»).

## Vacunas, odontología y referencias

Son módulos opcionales: el técnico los activa en la configuración. Para que alguien los use, su cuenta tiene que tener el rol **médico** o **enfermería** y estar vinculada a su ficha de **Personal** activa. El odontólogo necesita además la profesión **odontología** en su ficha. Las referencias (enviadas o recibidas) solo las ve el personal de salud: el administrador ve sus cifras en **Reportes**.

## Avisos por SMS o WhatsApp

Si el técnico activó los avisos (ver la [guía de instalación](../INSTALACION.md), sección 5.5), el menú **Avisos** muestra:

- Los **canales** activos y si les falta algún dato.
- Cuántos avisos salieron, cuántos esperan, cuántos no se pudieron enviar, vencieron o se cancelaron en los últimos 30 días, por tipo.
- Los últimos avisos con su estado y, si falló, el tipo de error (por ejemplo `http-401`: clave del canal equivocada; `ConnectionException`: el celular de los SMS o internet no responde).

Los tipos de aviso son: confirmación y recordatorio de fichas, «faltan pocos turnos», vacunas pendientes y **controles materno-infantiles** (el día antes del próximo control prenatal, de puerperio o de crecimiento; el texto solo dice «un control de salud»).

Nunca muestra números ni textos: se borran al enviar. Solo reciben avisos los pacientes que **aceptaron** (casilla en la ficha del paciente). Si muchos avisos quedan «Por enviar», revisa que el celular de los SMS esté encendido, con saldo y en el Wi-Fi, y que las tareas programadas estén corriendo (`salud:verificar`).

## Seguridad

- No compartas tu contraseña. Cada persona usa su cuenta.
- La **historia clínica** solo la leen los profesionales que atienden: el administrador no la ve (salvo que también tenga el rol médico y su ficha de personal). Si un profesional deja el centro, desactiva su cuenta.
- Guarda el **sobre de claves** que deja el técnico (respaldos, QR, base de datos) en un lugar seguro, fuera del servidor.
- Una vez por semana, el disco de respaldos se lleva fuera del centro (ver la guía de instalación).
