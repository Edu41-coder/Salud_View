# Manual de ventanilla (admisión) — Salud View

Para el personal de admisión. Ingresa con tu usuario y contraseña desde el navegador de la ventanilla y entra a **Citas → Ventanilla**.

> El sistema funciona **sin internet**. Si se corta internet, sigue atendiendo igual.

## Dar una ficha (paciente que llega sin cita)

1. **Buscar al paciente:** escribe su CI (o nombre y apellido) y pulsa **Buscar**.
   - Si no aparece: **+ Registrar paciente nuevo**. Copia los datos **del carnet**. Para niños o personas sin carnet, marca **No tiene carnet de identidad**: el sistema le da un código temporal `SD-…`.
   - **Avisos por SMS o WhatsApp:** si el centro los usa, pregunta al paciente si quiere recibirlos (recordatorio de su ficha, aviso cuando faltan pocos turnos, vacunas de sus hijos). Marca **Acepta recibir avisos** solo si dice que sí y anota su celular. Se puede cambiar cuando quiera, en **Pacientes → Editar**.
2. Elige al paciente. En **Dar ficha** verás los servicios con las fichas que quedan hoy.
3. Si corresponde, elige **Atención preferente**: mujer embarazada, adulto mayor (60+), persona con discapacidad o emergencia. Estas personas pasan antes en la cola.
4. Pulsa **Dar ficha**. Aparece el número de turno (por ejemplo `A-015`) y la espera estimada.
5. **Imprimir ticket** y entrégalo. Luego **Siguiente paciente**.

El ticket y la pantalla de la sala muestran solo el número y el consultorio, **nunca el nombre**.

**Recién nacidos:** cuando enfermería registra un parto, el bebé queda como paciente con el nombre «Recién nacido», los apellidos de la madre y un código temporal `SD-…`. Cuando la familia traiga su nombre (o su certificado de nacimiento), búscalo por el código o por los apellidos y completa sus datos en **Pacientes → Editar**.

Si la persona se va antes de ser llamada: en la lista **Turnos emitidos hoy**, **Cancelar**. La ficha vuelve a quedar libre.

## Validar una cita con QR (reservada por internet o por teléfono)

1. Entra a **Validar cita con QR**.
2. Lee el QR del comprobante con el **lector** (impreso o en la pantalla del celular). Si no se puede leer, escribe el **código corto** (`XXXX-XXXX`) en el mismo campo y pulsa **Validar**.
3. **Cita válida:** el sistema muestra nombre y CI. **Compáralos con el carnet físico.** Si es la misma persona: **Es la misma persona: dar turno**.
4. Si el sistema pide el **CI del carnet físico** (la cita todavía no llegó a este centro): escríbelo con su complemento. Si la firma coincide, elige al paciente y el servicio y pulsa **Dar turno**.

Rechazos frecuentes:

| Mensaje | Qué significa | Qué hacer |
|---|---|---|
| Este QR ya fue usado. | El QR ya se canjeó por un turno | No se puede usar dos veces. Si hay dudas, avisa al responsable. |
| La cita es para el …, no para hoy. / … ya pasó. | La cita es de otro día | Indicar la fecha correcta, o dar una ficha normal si quedan. |
| La cita es de otro centro (CS-…). | La cita es para otro establecimiento | Orientar al paciente. |
| La firma no coincide… | QR alterado, de otro centro, o el CI escrito no es el de la cita | No dar turno con ese QR. Revisar el carnet. |
| No hay ninguna cita con ese código en este centro. | El código corto solo sirve si la cita ya llegó a este centro | Leer el QR con el lector. |

## Reservar para otro día (por teléfono o en persona)

1. Busca al paciente y pulsa **Reservar para otro día**.
2. Elige el servicio y **Ver horarios libres**. Elige el día y la hora.
3. **Reservar y ver comprobante**. Imprime el comprobante (tiene QR y código corto). Por teléfono, dicta al paciente el **día, la hora y el código corto**.
4. Las reservas del día están en **Citas reservadas**. Desde ahí también se cancelan.

## Recuerda

- Pide siempre el carnet. El QR solo vale junto con el carnet de su dueño.
- No escribas nombres ni CI en papeles sueltos ni en mensajes.
- Al terminar el turno de trabajo, pulsa **Salir**.
