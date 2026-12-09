# Plan del piloto municipal — Salud View (módulo Citas)

**Objetivo:** demostrar, con datos medidos en un centro real, que Salud View reduce la espera y las filas, para presentarlo a otros municipios y a la SEDES.

**Alcance:** un centro de salud de primer nivel del municipio piloto, con 2 a 4 consultorios. Ocho semanas de uso real después de dos semanas de línea base.

## 1. Cronograma (12 semanas)

| Semana | Actividad | Responsable |
|---|---|---|
| −3 | Acuerdo con el municipio y el director del centro; elección del centro; compra o asignación del hardware ([guía, sección 1](../INSTALACION.md#1-hardware-mínimo-por-centro)) | Municipio, Salud View |
| −2 y −1 | **Línea base (antes):** medición manual con la planilla, sin el sistema | Personal del centro, con apoyo de Salud View |
| −1 | Instalación del servidor y los equipos; carga de personal, consultorios y horarios | Técnico municipal, Salud View |
| 0 | **Capacitación** por rol (sección 4) y un día de prueba en paralelo con el sistema de siempre | Salud View |
| 1 a 8 | **Uso real.** Visitas de seguimiento las semanas 1, 2, 4 y 8 | Centro, Salud View |
| 3 | Se abre la reserva en línea (si el central está disponible) | Municipio, Salud View |
| 9 | Exportar indicadores, comparar con la línea base y redactar el informe ([plantilla](INFORME_PLANTILLA.md)) | Salud View, director |
| 10 | Presentación de resultados al municipio y a la SEDES | Municipio, Salud View |

## 2. Indicadores y cómo se miden

Se usan **las mismas definiciones antes y después**, para que la comparación sea justa.

| Indicador | Definición | Antes (línea base) | Después (sistema) |
|---|---|---|---|
| **Espera** | Minutos desde que la persona recibe su ficha hasta que el consultorio la llama. Se reporta la **mediana** y el **percentil 90** (9 de cada 10 esperan menos) | Planilla: hora de la ficha y hora del llamado, anotadas por un observador | Citas → Indicadores (automático) |
| **Fichas emitidas** | Fichas por día y por servicio | Cuaderno de fichas del centro | Automático |
| **Inasistencia a reservas** | % de citas reservadas con anticipación a las que la persona no vino | Cuaderno de citas | Automático (reservas por internet y por teléfono) |
| **Satisfacción** | % de respuestas «bien» o «muy bien» a «¿Cómo fue tu atención hoy?» | Papeleta de 4 caritas, mismas opciones | Tablet de la sala de espera (automático) |
| **Hora de llegada** | Hora a la que llegan las primeras personas a hacer fila | Observación, 3 días por semana | Observación, mismos días de la semana |
| **Fichas en línea** | % de fichas obtenidas sin ir al centro | 0 % | Automático (Por canal) |

La hora de llegada no la mide el sistema, pero es el cambio que más nota la población (hacer fila de madrugada).

### Muestreo de la línea base

- Diez días hábiles, de lunes a viernes, durante todo el horario de atención.
- Un observador por día (puede ser un estudiante o un promotor) anota **cada** ficha en la [planilla](planilla-linea-base.csv): servicio, hora de la ficha y hora del llamado. **Sin nombres ni CI.**
- La encuesta en papel se ofrece a la salida, a todas las personas que quieran responder; se depositan en una caja cerrada.

### Cuidados

- Comparar los mismos días de la semana y, si se puede, el mismo mes (las campañas de vacunación o las épocas de lluvia cambian la demanda).
- Anotar en el informe cualquier cambio externo: más personal, un médico de vacaciones, cortes de luz.
- El sistema calcula la espera solo para fichas llamadas desde el consultorio: los médicos tienen que usar **Llamar al siguiente** y **Finalizar atención** siempre.

## 3. Criterios de éxito (propuestos, a acordar con el municipio)

| Indicador | Meta a las 8 semanas |
|---|---|
| Espera mediana | 30 % menos que la línea base |
| Hora de llegada de los primeros pacientes | 1 hora más tarde que en la línea base |
| Satisfacción | 80 % o más de «bien» o «muy bien» |
| Uso del sistema | 95 % de las fichas del día emitidas en el sistema |
| Disponibilidad | El centro atendió todos los días, con o sin internet |

## 4. Capacitación

| Rol | Duración | Contenido | Material |
|---|---|---|---|
| Ventanilla | 2 horas + acompañamiento el primer día | Buscar y registrar pacientes, dar fichas, atención preferente, validar QR, reservas por teléfono | [Manual de ventanilla](../manuales/VENTANILLA.md) |
| Médicos y enfermeras | 30 minutos | Llamar, atender, finalizar, ausentes | [Manual del consultorio](../manuales/CONSULTORIO.md) |
| Director / administrador | 2 horas | Horarios y cupos por canal, ausencias, cuentas, indicadores, respaldos | [Manual del administrador](../manuales/ADMINISTRADOR.md) |
| Técnico municipal | 4 horas | Instalación completa en un equipo de práctica, respaldos y restauración, problemas frecuentes | [Guía de instalación](../INSTALACION.md) |

Además, carteles en la sala de espera: cómo leer la pantalla de turnos y cómo sacar la ficha por internet.

## 5. Riesgos y qué hacer

| Riesgo | Qué hacer |
|---|---|
| Cortes de luz | UPS en el servidor; la base se respalda cada noche |
| Rechazo del personal | Capacitar por rol, acompañar la primera semana, un responsable por turno para dudas |
| Un médico no usa el consultorio en el sistema | Sin el llamado no hay espera medida: hablar con el director; mostrar sus propios indicadores |
| Fallas del lector de QR | Código corto de respaldo; lector de repuesto |
| Pacientes sin celular o sin internet | Las fichas presenciales siguen existiendo (los cupos por canal lo garantizan) |
| Datos personales | Sin nombres en pantalla ni tickets, cuentas por persona, bitácora de auditoría, respaldos cifrados |

## 6. Datos para el informe

Al final del piloto:

1. En **Citas → Indicadores**, elige las 8 semanas y **Descargar para Excel (CSV)**. Repite por cada mes, si se quiere ver la evolución.
2. Pasa la planilla de la línea base a Excel y calcula la mediana y el percentil 90 de la espera con las mismas fórmulas (`MEDIANA`, `PERCENTIL.INC(…;0,9)`).
3. Completa la [plantilla del informe](INFORME_PLANTILLA.md).
