# Modelo de datos — Salud View

Mapa completo de la base de datos `salud_view` (MariaDB, `utf8mb4`). Las tablas se crean con migraciones en la etapa indicada; este documento se actualiza cuando cambia una migración.

## Convenciones

- **Clave primaria:** UUID v7 (`HasUuids`) en todas las tablas del dominio, para que los registros creados en el central y en cada centro nunca choquen. Las tablas internas de Laravel mantienen su clave original.
- **Ids deterministas** (excepciones a UUID v7, para que dos instancias sin conexión creen el mismo registro): `centros`, `servicios` y `cit_feriados` usan UUID v5 de su clave natural (trait `IdDeterminista`); `cit_cupos` usa UUID v5 de (horario, fecha, hora); `pacientes` con CI usa un id derivado por HMAC con `SALUD_RED_CLAVE` (`Paciente::idPara`), que no revela el CI.
- **Prefijos:** el núcleo no lleva prefijo; el módulo Citas usa `cit_`, Historia Clínica `hcl_`, Farmacia `far_`, Odontología `odo_`, Vacunas `vac_` y Referencias `ref_`.
- **Columnas de sincronización** (tablas marcadas con 🔄): `origen` (`central` / código de la instalación que creó el registro, según `SALUD_CENTRO`), `sincronizado_en` (nullable; el `updated_at` de la última versión acordada con el otro lado: si `updated_at` es posterior, hay cambios pendientes), además de `created_at` y `updated_at` de Laravel. En las migraciones: `$table->sincronizable()`; en los modelos: el trait `App\Models\Concerns\Sincronizable`.
- **Auditoría:** los modelos con el trait `Auditable` anotan en `auditoria` las altas, ediciones y bajas hechas por un usuario autenticado.
- **Borrado:** las tablas del dominio usan *soft deletes* (`deleted_at`). Los datos de salud no se borran físicamente.
- **Datos sensibles** (🔒): se guardan cifrados con el cifrado de Laravel (`encrypted` cast, con `APP_KEY`). Los que viajan entre centros (🔒🌐, solo en Referencias) usan el cast `App\Casts\CifradoRed`, con una clave derivada de `SALUD_RED_CLAVE`, la misma en toda la red.

## Diagrama general

```mermaid
erDiagram
    centros ||--o{ centro_servicio : ofrece
    servicios ||--o{ centro_servicio : "se ofrece en"
    centros ||--o{ consultorios : tiene
    centros ||--o{ personal : emplea
    centros ||--o{ users : "trabajan en"
    personal |o--o| users : "accede como"

    personal ||--o{ cit_horarios : atiende
    servicios ||--o{ cit_horarios : en
    consultorios ||--o{ cit_horarios : en
    cit_horarios ||--o{ cit_cupos : genera
    cit_cupos ||--o| cit_citas : "se asigna a"
    pacientes ||--o{ cit_citas : reserva
    cit_citas ||--o| cit_turnos : "se convierte en"
    cit_citas ||--o| cit_qr_usados : "se valida con"
    centros ||--o| cit_claves_qr : "firma con (central)"

    cit_citas ||--o| hcl_consultas : "CitaAtendida"
    pacientes ||--o{ hcl_consultas : tiene
    pacientes ||--o| hcl_antecedentes : tiene
    hcl_consultas ||--o{ hcl_diagnosticos : tiene
    hcl_cie10 ||--o{ hcl_diagnosticos : codifica
    hcl_consultas ||--o| hcl_recetas : emite
    hcl_recetas ||--o{ hcl_receta_items : contiene
    hcl_consultas ||--o{ hcl_aclaraciones : "se aclara con"
    hcl_recetas ||--o| far_recetas : "RecetaEmitida"
    pacientes ||--o{ hcl_preconsultas : tiene
    hcl_preconsultas |o--o| hcl_consultas : "pasa a"
    pacientes ||--o{ hcl_embarazos : tiene
    hcl_embarazos ||--o{ hcl_controles_prenatales : tiene
    pacientes ||--o{ hcl_controles_crecimiento : tiene
    hcl_embarazos ||--o{ hcl_examenes_prenatales : tiene
    hcl_embarazos ||--o| hcl_partos : "termina en"
    hcl_partos ||--o{ hcl_recien_nacidos : nacen
    hcl_recien_nacidos |o--o| pacientes : "se registra como"
    hcl_embarazos ||--o{ hcl_controles_puerperio : tiene
    pacientes ||--o{ hcl_suplementos : recibe
    pacientes ||--o{ hcl_atenciones_enfermeria : tiene
    hcl_atenciones_enfermeria ||--o{ hcl_enfermeria_procedimientos : incluye
    hcl_atenciones_enfermeria ||--o{ hcl_enfermeria_medicamentos : aplica
    hcl_atenciones_enfermeria ||--o| far_recetas : "RecetaEmitida"
    pacientes ||--o{ far_recetas : recibe
    far_recetas ||--o{ far_receta_items : contiene
    far_recetas ||--o{ far_dispensaciones : "se entrega en"
    far_medicamentos ||--o{ far_lotes : "en existencia"
    far_lotes ||--o{ far_movimientos : "kárdex"
    far_dispensaciones ||--o{ far_movimientos : "sale de"
```

---

## Núcleo (`app/`)

### `centros` 🔄 — Etapa 1
Establecimientos de salud. Se crean en el central y **todos** se descargan a cada centro (directorio de la red, desde la Etapa 13: destinos de referencias y carnet de vacunas).

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| codigo | varchar(20) | Único. Ej.: `CS-045` |
| nombre | varchar(150) | |
| nivel | tinyint | 1, 2 o 3. Se deduce siempre del tipo al guardar |
| tipo | varchar(40) | `puesto_salud`, `centro_ambulatorio`, `centro_internacion`, `hospital_segundo_nivel`, `hospital_tercer_nivel`, `instituto` (enum `App\Enums\TipoCentro`) |
| departamento | varchar(30) | `LP`, `CB`, `SC`, `OR`, `PT`, `CH`, `TJ`, `BN`, `PD` |
| municipio | varchar(80) | |
| direccion, telefono | varchar | Nullable |
| latitud, longitud | decimal(10,7) | Nullable |
| activo | boolean | |

### `servicios` 🔄 — Etapa 1
Catálogo nacional de servicios (Medicina General, Pediatría, Odontología, Ginecología…).

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| codigo | varchar(20) | Único |
| nombre | varchar(100) | |
| activo | boolean | |

### `centro_servicio` 🔄 — Etapa 1
Qué servicios ofrece cada centro y cómo se numeran sus turnos.

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| centro_id | uuid | FK → centros |
| servicio_id | uuid | FK → servicios |
| prefijo_turno | char(2) | Letra del turno: `A` → `A-015` |
| activo | boolean | |

Índices únicos: (centro_id, servicio_id) y (centro_id, prefijo_turno).

### `consultorios` 🔄 — Etapa 1

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| centro_id | uuid | FK → centros |
| nombre | varchar(60) | Ej.: "Consultorio 3" (se muestra en la pantalla de turnos) |
| activo | boolean | |

Índice único: (centro_id, nombre).

### `personal` 🔄 — Etapa 1
Médicos, enfermeras y demás profesionales.

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| centro_id | uuid | FK → centros |
| user_id | bigint | FK → users, nullable y único (no todo el personal usa el sistema) |
| ci | varchar(20) | |
| nombres, apellidos | varchar(100) | |
| profesion | varchar(40) | `medico`, `enfermeria`, `odontologia`, `nutricion`, `psicologia`, `bioquimica`, `otro` (enum `App\Enums\Profesion`) |
| matricula_profesional | varchar(30) | Nullable |
| activo | boolean | |

Índice único: (centro_id, ci).

### `pacientes` 🔄 — Etapa 1
Un paciente se registra **una sola vez** y lo comparten todos los módulos. Desde la Etapa 6 también se registra en el portal del paciente (central, `origen = central`): el registro se crea junto con su primera ficha, con `centro_registro_id` = el centro elegido.

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| ci | varchar(20) | Nullable (niños y personas sin documento) |
| ci_complemento | varchar(5) | Cadena vacía (no NULL) si no hay complemento, para que el índice único funcione. Ej.: `1B` |
| ci_expedido | char(2) | Nullable. `LP`, `CB`, `SC`… |
| sin_documento | boolean | Si no tiene CI se le asigna `codigo_temporal` |
| codigo_temporal | varchar(20) | Nullable, único |
| nombres | varchar(100) | |
| apellido_paterno, apellido_materno | varchar(60) | Nullable (uno de los dos puede faltar) |
| fecha_nacimiento | date | |
| sexo | char(1) | `F`, `M` |
| celular | varchar(20) | Nullable |
| acepta_avisos | boolean | Aceptó recibir avisos por SMS o WhatsApp (Etapa 14). Falso por defecto |
| idioma | char(2) | `es`, `qu`, `ay`, `gn` |
| direccion | varchar(200) | Nullable |
| centro_registro_id | uuid | FK → centros: dónde se registró |

Índice único: (ci, ci_complemento). Los pacientes sin documento tienen `ci` nulo y no chocan entre sí.

### `users` — Etapa 0 (Laravel) + Etapa 1
Tabla de Laravel (id numérico), ampliada con:

| Columna | Tipo | Notas |
|---|---|---|
| usuario | varchar(50) | Único. Se ingresa con él (no todo el personal tiene email) |
| email | varchar | Nullable, único |
| centro_id | uuid | FK → centros. Nulo para `admin_central` y `municipio` |
| ambito_departamento | char(2) | Solo `municipio` (Etapa 11): departamento de su ámbito |
| ambito_municipio | varchar(80) | Solo `municipio`: municipio de su ámbito, como en `centros.municipio` |
| activo | boolean | Una cuenta inactiva no puede ingresar y se cierra su sesión |

### Roles y permisos — Etapa 1
Tablas de `spatie/laravel-permission` 8.x (MIT), sin equipos (`teams`): `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`.
Roles: `admin_central`, `admin_centro`, `admision`, `medico`, `pantalla`, `farmacia` (Etapa 9), `municipio` (Etapa 11, solo en el central) y `enfermeria` (Etapa 12).

### `auditoria` — Etapa 1
Quién vio o cambió qué. Indispensable para la futura Historia Clínica.

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| user_id | bigint | FK → users |
| centro_id | uuid | Nullable |
| accion | varchar(30) | `ver`, `crear`, `editar`, `eliminar`, `validar_qr`… |
| entidad | varchar(60) | Ej.: `paciente`, `cit_cita` |
| entidad_id | varchar(36) | Texto: algunas entidades (users) tienen id numérico |
| detalle | json | Campos cambiados (nunca datos clínicos en claro) |
| ip | varchar(45) | |
| created_at | timestamp | Solo inserción; nunca se edita |

### Sincronización — Etapa 5

| Tabla | Para qué |
|---|---|
| `sync_outbox` | Solo en el local. Cambios pendientes de enviar: `entidad`, `entidad_id` (único juntos), `operacion` (`guardar`/`eliminar`), `version` (sube en cada cambio), `intentos`, `proximo_intento`, `ultimo_error` (código, nunca el mensaje). **No guarda datos**: se leen de la tabla al enviar |
| `sync_log` | Historial de cada subida y bajada: `centro` (en el central, quién se conectó), `tipo`, `exito`, `enviados`, `recibidos`, `errores`, `conflictos`, `cursor` (bajada), `mensaje` (sin datos personales), `inicio`, `fin` |
| `sync_conflictos` | Cambios concurrentes o duplicados: `entidad`, `entidad_id`, `motivo` (`concurrente`/`duplicado`), `campos` (json, solo nombres), `ganador`, `emisor`, `revisado_en`, `revisado_por` → `users` |
| `personal_access_tokens` | Sanctum: un token por centro (`tokenable` = `centros`, con `uuidMorphs`), solo en el central |

Qué se sincroniza (registro `RegistroSync`, orden de subida entre paréntesis): bajan del central `centros`, `servicios` (10) y `cit_feriados` (15); suben del local `centro_servicio`, `consultorios`, `personal` (20, sin `user_id`), `pacientes` (30, compartidos), `cit_horarios`, `cit_bloqueos` (40), `cit_citas` (60, sin `creada_por`, con su cupo como adjunto) `cit_turnos` (70) y `cifras` (90, Etapa 11). Las citas del centro también bajan. `cit_cupos`, `cit_qr_usados` y `cit_claves_qr` no se sincronizan como tablas.

### `cifras` 🔄 — Etapa 11
Cifras de los reportes de cada centro para el consolidado municipal. Las calcula el centro (`salud:cifras`, cada noche) y suben al central. **Solo números**: nunca pacientes, nombres ni textos clínicos.

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK. UUID v5 de centro, reporte y periodo: recalcular nunca duplica |
| centro_id | uuid | FK → centros |
| reporte | varchar(60) | `historia.produccion`, `historia.morbilidad`, `historia.vigilancia`, `farmacia.movimiento` |
| periodo | varchar(10) | `2026-11` (mes) o `2026-S48` (semana epidemiológica) |
| datos | json | Conteos sumables entre centros (mapas por clave, números en las hojas) |
| generado_en | datetime | Último cálculo |
| origen, sincronizado_en | | Sincronización |

Único: (`centro_id`, `reporte`, `periodo`). Sube del local (orden 90); no baja.

### Tablas internas de Laravel — Etapa 0
`users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations`. La Etapa 5 agrega `personal_access_tokens` (Sanctum, ver arriba).

### `notificaciones` — Etapa 14
Cola de avisos al paciente (SMS, WhatsApp). No se sincroniza: cada instalación envía los suyos.

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| centro_id | uuid | FK → centros, nullable |
| tipo | varchar(40) | `citas.confirmacion`, `citas.recordatorio`, `citas.turno`, `vacunas.recordatorio` |
| clave | varchar(150) | Única: evita repetir un aviso (p. ej. `cita-recordatorio:<id>`) |
| celular, texto | text 🔒 | Cifrados; **se borran** (null) cuando el aviso se cierra |
| estado | varchar(12) | `pendiente`, `enviada`, `fallida`, `vencida`, `cancelada` |
| canal | varchar(20) | Por dónde salió (`sms`, `whatsapp`, `simulado`…) |
| intentos | tinyint | |
| enviar_desde | datetime | Respeta el horario de avisos y la espera entre reintentos |
| vence_en | datetime | Nullable. Después ya no se envía (p. ej. la hora de la cita) |
| enviada_en | datetime | Nullable |
| error | varchar(60) | Solo el tipo de error (`http-401`, `ConnectionException`), nunca el mensaje |

---

## Módulo Citas (`modulos/Citas/`, prefijo `cit_`)

### `cit_horarios` 🔄 — Etapa 1
Plantilla semanal de atención de un profesional.

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| centro_id | uuid | FK → centros |
| personal_id | uuid | FK → personal |
| servicio_id | uuid | FK → servicios |
| consultorio_id | uuid | FK → consultorios |
| dia_semana | tinyint | 1 = lunes … 7 = domingo |
| hora_inicio, hora_fin | time | |
| duracion_min | smallint | Minutos por atención |
| cupos_online | smallint | Reparto por canal |
| cupos_presencial | smallint | |
| cupos_prioridad | smallint | |
| vigente_desde | date | |
| vigente_hasta | date | Nullable |

### `cit_cupos` 🔄 — Etapa 2
Cada espacio de atención reservable. Los genera `salud:generar-cupos` (y cada vez que se crea o edita un horario).

**Excepción a UUID v7:** el `id` es un UUID **v5 determinista** calculado de (horario, fecha, hora) con `Cupo::idPara()`. Así el central y cada centro generan los mismos cupos con los mismos ids sin necesidad de conexión, y volver a generar nunca duplica (`insertOrIgnore` + índice único). No se audita: lo crea el sistema.

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| horario_id | uuid | FK → cit_horarios |
| centro_id, personal_id, servicio_id, consultorio_id | uuid | Copiados del horario para consultar rápido |
| fecha | date | |
| hora | time | |
| canal | varchar(12) | `online`, `presencial`, `prioridad` (enum `CanalCupo`). Se intercalan a lo largo del horario |
| estado | varchar(12) | `libre`, `reservado`, `bloqueado` (enum `EstadoCupo`). `bloqueado` lo calcula `AplicadorBloqueos` según feriados y ausencias; nunca toca los `reservado` |
| liberado_en | timestamp | Nullable: cuándo pasó de `online` a `presencial` |

Índice único: (horario_id, fecha, hora). Índices: (centro_id, fecha, servicio_id, canal, estado) y (personal_id, fecha).

### `cit_feriados` 🔄 — Etapa 2
Los mantiene el administrador central. `FeriadosSeeder` (dato base, también en producción) carga los nacionales y departamentales del año actual y el siguiente, con Carnaval, Viernes Santo y Corpus Christi calculados desde la Pascua.

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| fecha | date | |
| descripcion | varchar(100) | |
| departamento | char(2) | Nullable: nulo = feriado nacional |

### `cit_bloqueos` 🔄 — Etapa 2
Ausencias de un profesional (vacaciones, capacitación, licencia). Soft deletes. Un cupo queda bloqueado si su hora de inicio cae en [desde, hasta).

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| centro_id | uuid | FK → centros (para la autorización por centro) |
| personal_id | uuid | FK → personal |
| desde, hasta | datetime | |
| motivo | varchar(150) | |

### `cit_citas` 🔄 — Etapa 3 ✅

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK (va en el QR) |
| cupo_id | uuid | FK → cit_cupos (no único: una cita cancelada libera su cupo) |
| paciente_id | uuid | FK → pacientes |
| centro_id | uuid | FK → centros |
| canal_origen | varchar(12) | `web`, `whatsapp`, `sms`, `telefono`, `promotor`, `ventanilla` |
| estado | varchar(12) | `reservada`, `confirmada`, `presente`, `atendida`, `ausente`, `cancelada` |
| prioridad | varchar(20) | Nullable: `embarazada`, `adulto_mayor`, `discapacidad`, `emergencia` |
| codigo_corto | varchar(9) | Código de respaldo `XXXX-XXXX` (alfabeto de Crockford), derivado de la firma. Único |
| creada_por | bigint | FK → users, nullable (nula si la reservó el paciente) |
| cancelada_en | timestamp | Nullable |

### `cit_turnos` 🔄 — Etapa 3 ✅
El número en la cola del día.

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| cita_id | uuid | FK → cit_citas, único |
| centro_id, servicio_id, consultorio_id | uuid | |
| personal_id | uuid | FK → personal. Cada profesional tiene su propia cola |
| fecha | date | |
| prefijo | char(2) | Del servicio: `A` |
| secuencia | smallint | `15` |
| numero | varchar(8) | `A-015` (para mostrar) |
| nivel_prioridad | tinyint | 0 normal, 1 prioridad, 2 emergencia. Orden: nivel desc, secuencia |
| estado | varchar(12) | `en_espera`, `llamado`, `en_atencion`, `atendido`, `ausente`, `cancelado` |
| veces_llamado | tinyint | |
| primer_llamado_en | timestamp | Nullable. Mide la espera (desde la emisión) |
| llamado_en, atendido_en | timestamp | Nullable. `llamado_en` cambia al volver a llamar |

Índice único: (centro_id, fecha, prefijo, secuencia).

### `cit_qr_usados` — Etapa 4 ✅
Impide que un QR se use dos veces. Es solo local: no se sincroniza como tabla, porque el estado de la cita ya viaja en `cit_citas`.

| Columna | Tipo | Notas |
|---|---|---|
| cita_id | uuid | PK |
| centro_id | uuid | |
| validado_por | bigint | FK → users, nullable |
| metodo | varchar(10) | `qr`, `codigo` (código corto escrito a mano) |
| ci_escrito | boolean | `true` si la cita no estaba sincronizada y se usó el CI del carnet |
| usado_en | timestamp | |

---

### `cit_claves_qr` — Etapa 4 ✅
Clave HMAC de cada centro, **solo en el servidor central** (el local tiene la suya en `.env`: `SALUD_QR_KEY`). No se sincroniza.

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| centro_id | uuid | FK → centros, único |
| clave 🔒 | text | Cifrada con `APP_KEY` (`base64:` + 32 bytes) |
| clave_anterior 🔒 | text | Nullable. Sigue validando los QR entregados durante una rotación |
| rotada_en | timestamp | Nullable |

### `cit_encuestas` 🔄 — Etapa 7
Encuesta de satisfacción anónima de la sala de espera («¿Cómo fue tu atención hoy?»). Sube al central para los indicadores consolidados.

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| centro_id | uuid | FK → centros |
| fecha | date | Índice con centro_id |
| puntaje | tinyint | 1 = mal, 2 = regular, 3 = bien, 4 = muy bien |
| origen, sincronizado_en | | Sincronización |
| created_at, updated_at | timestamp | |

No guarda quién respondió, ni su turno, ni el equipo. Los indicadores del piloto (`MetricasCitas`) se calculan de `cit_turnos`, `cit_citas` y `cit_encuestas`; no tienen tabla propia.

---

## Módulo Historia Clínica (`modulos/HistoriaClinica/`, prefijo `hcl_`) — Etapa 8

**Ninguna tabla se sincroniza** (sin 🔄): la historia queda en el servidor del centro y viaja solo en los respaldos cifrados. Los textos 🔒 se cifran con la `APP_KEY` de la instalación: sin ella, un respaldo restaurado no se puede leer. Ids UUID v7, salvo `hcl_cie10` (el código es la clave).

### `hcl_cie10`
Catálogo CIE-10. Básico de fábrica (`Cie10Seeder`, unos 140 códigos); el oficial se importa con `php artisan salud:cie10 archivo.csv`, que agrega y actualiza pero nunca borra.

| Columna | Tipo | Notas |
|---|---|---|
| codigo | varchar(7) | PK. Ej.: `J06.9`, `I10` |
| descripcion | varchar(255) | |

### `hcl_consultas` 🔒
Una atención registrada por un profesional. `borrador` (solo la ve y edita su autor) → `cerrada` (ya no cambia: el modelo lo impide; solo se completan `cita_id` y `servicio_id`). Soft delete: un borrador descartado no se borra.

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| centro_id | uuid | FK → centros |
| paciente_id | uuid | FK → pacientes. Índice con atendida_en |
| personal_id | uuid | FK → personal (autor). Índice con estado |
| servicio_id | uuid | FK → servicios. Nullable |
| cita_id | uuid | Nullable, único, **sin llave foránea** (el módulo Citas puede estar desactivado). Lo llena el evento `CitaAtendida` |
| atendida_en | datetime | |
| primera_vez | boolean | Primera consulta del paciente en el centro en el año (SNIS: nueva / repetida) |
| estado | varchar(15) | `borrador`, `cerrada` |
| cerrada_en | datetime | Nullable |
| motivo, enfermedad_actual, examen_fisico, plan 🔒 | text | Nullable. Para cerrar hacen falta el motivo y un diagnóstico |
| presion_sistolica, presion_diastolica, frecuencia_cardiaca, frecuencia_respiratoria | smallint | Nullable |
| temperatura | decimal(4,1) | °C. Nullable |
| saturacion | tinyint | %. Nullable |
| peso | decimal(5,2) | kg. Nullable |
| talla | decimal(4,1) | cm. Nullable (el IMC se calcula, no se guarda) |
| created_at, updated_at, deleted_at | timestamp | |

### `hcl_diagnosticos`

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| consulta_id | uuid | FK → hcl_consultas |
| cie10_codigo | varchar(7) | FK → hcl_cie10 |
| tipo | varchar(12) | `presuntivo`, `definitivo` |
| principal | boolean | Uno por consulta |
| orden | tinyint | |
| created_at, updated_at | timestamp | |

### `hcl_recetas` y `hcl_receta_items`
Una receta por consulta; se emite al cerrarla (`emitida_en` y evento `RecetaEmitida`).

| Tabla | Columnas |
|---|---|
| `hcl_recetas` | id, consulta_id (FK, único), emitida_en (nullable), timestamps |
| `hcl_receta_items` | id, receta_id (FK), orden, medicamento varchar(150), codigo_liname varchar(20) (nullable, para Farmacia), cantidad smallint (nullable), indicaciones 🔒 text (nullable), timestamps |

### `hcl_antecedentes` 🔒

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| paciente_id | uuid | FK → pacientes, único |
| alergias, personales, familiares 🔒 | text | Nullable. Las alergias se muestran en rojo en cada consulta |
| created_at, updated_at | timestamp | |

### `hcl_aclaraciones` 🔒
Notas del autor sobre una consulta cerrada; lo escrito antes no cambia.

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| consulta_id | uuid | FK → hcl_consultas |
| personal_id | uuid | FK → personal |
| texto 🔒 | text | |
| created_at | timestamp | |

Auditoría: crear y editar consultas, antecedentes y aclaraciones (solo nombres de campos), más `ver-historia` (pacientes), `ver` e `imprimir-receta` (hcl_consultas).

### `hcl_preconsultas` 🔒 — Etapa 12
Signos vitales que toma enfermería antes de la consulta. Los que la consulta no tenga se copian a ella al abrirla ese mismo día.

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| centro_id, paciente_id, personal_id | uuid | FK (personal = quien la tomó) |
| tomada_en | datetime | Índices (centro_id, tomada_en) y (paciente_id, tomada_en) |
| presion_sistolica … talla | | Las mismas columnas de signos que `hcl_consultas` |
| nota 🔒 | text | Lo que refiere el paciente. Nullable |
| consulta_id | uuid | FK → hcl_consultas, única, nullable: la consulta a la que pasó |
| created_at, updated_at | timestamp | |

### `hcl_embarazos` y `hcl_controles_prenatales` 🔒 — Etapa 12

| Tabla | Columnas |
|---|---|
| `hcl_embarazos` | id, centro_id, paciente_id, personal_id (quien lo captó), fum date (nullable), fpp date, gestas, partos, cesareas, abortos, peso_previo, talla_madre, planeado (nullable; Etapa 15), riesgo (`bajo`, `alto`), factores_riesgo 🔒, estado (`en_curso`, `terminado`), terminado_en, desenlace (`parto`, `cesarea`, `aborto`, `referida`, `otro`), timestamps |
| `hcl_controles_prenatales` | id, embarazo_id (FK), centro_id, personal_id, fecha, numero (único por embarazo), edad_gestacional (días, desde la FUM o FPP − 280), peso, presion_sistolica, presion_diastolica, altura_uterina, fcf, presentacion (`cefalica`, `podalica`, `transversa`), movimientos_fetales (nullable), edema, hierro, proximo_control (date, nullable; Etapa 15), observaciones 🔒, timestamps |

### `hcl_controles_crecimiento` 🔒 — Etapa 12

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| centro_id, paciente_id, personal_id | uuid | FK |
| fecha | date | |
| edad_dias | smallint | A la fecha del control (hasta 1856, 5 años) |
| peso, talla, perimetro_cefalico | decimal | kg, cm, cm (perímetro nullable) |
| medicion | varchar(10) | `acostado` (longitud) o `de_pie` (estatura) |
| z_peso_edad, z_talla_edad, z_peso_talla | decimal(4,2) | Puntaje Z de la OMS; null si no hay tablas importadas |
| proximo_control | date | Etapa 15. Nullable; índice (centro_id, proximo_control) |
| observaciones 🔒 | text | |
| created_at, updated_at | timestamp | |

### `hcl_oms_referencia` — Etapa 12
Tablas LMS de los patrones de crecimiento de la OMS, importadas con `salud:oms` (no vienen con el sistema). Clave primaria (indicador, sexo, x).

| Columna | Tipo | Notas |
|---|---|---|
| indicador | varchar(15) | `peso_edad`, `talla_edad` (x = edad en días), `peso_longitud`, `peso_estatura` (x = cm) |
| sexo | char(1) | `F`, `M` |
| x | decimal(6,1) | |
| l, m, s | decimal | Parámetros LMS |

Auditoría (Etapa 12): crear y editar preconsultas, embarazos y controles (solo nombres de campos), `ver` (hcl_embarazos) y `ver-crecimiento` (pacientes).

### Materno-infantil 🔒 — Etapa 15

| Tabla | Columnas |
|---|---|
| `hcl_examenes_prenatales` | id, embarazo_id, centro_id, personal_id, fecha, tipo (`grupo_factor`, `hemoglobina`, `vih`, `sifilis`, `glucemia`, `orina`, `hepatitis_b`, `otro`), resultado 🔒, alterado (boolean), timestamps |
| `hcl_partos` | id, embarazo_id (único), centro_id, personal_id (quien lo registró), fecha_hora, edad_gestacional (días), tipo (`vaginal`, `cesarea`), lugar (`este_centro`, `otro_establecimiento`, `domicilio`, `en_camino`), atendido_por (`medico`, `enfermeria`, `partera`, `familiar`, `otro`), complicado, complicaciones 🔒, timestamps |
| `hcl_recien_nacidos` | id, parto_id (FK, cascada), paciente_id (nullable: el paciente creado si nació vivo), orden (único por parto), sexo, vivo, peso_gramos, talla, perimetro_cefalico, apgar_1, apgar_5, observaciones 🔒, timestamps |
| `hcl_controles_puerperio` | id, embarazo_id, centro_id, personal_id, fecha, numero (único por embarazo), dias_posparto, presion_sistolica, presion_diastolica, temperatura, involucion_normal, loquios_normales, lactancia_exclusiva (nullable), anticoncepcion (`ninguno`, `condon`, `oral`, `inyectable`, `diu`, `implante`, `ligadura`, `mela`, `otro`), hierro, observaciones 🔒, proximo_control, timestamps |
| `hcl_suplementos_esquema` | id (autoincremental), suplemento (`VITA`, `CHISPITAS`, `HIERRO`…), nombre, dosis (única por suplemento), etiqueta, cantidad, edad_dias, edad_maxima_dias (nullable), orden, timestamps. Se carga con `salud:suplementos` |
| `hcl_suplementos` | id, centro_id, paciente_id, personal_id, fecha, suplemento, dosis, edad_dias, timestamps. Única (paciente_id, suplemento, dosis) |

Auditoría (Etapa 15): crear y editar exámenes, partos, recién nacidos, controles de puerperio y entregas de suplementos (solo nombres de campos).

### `hcl_atenciones_enfermeria` 🔒 — Etapa 18
Lo que enfermería hace sin médico (curación, inyectable, nebulización…). Su autor la corrige el mismo día; después solo se aclara.

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK. También es el id de la receta interna en `RecetaEmitida` (`far_recetas.receta_origen_id`) |
| centro_id, paciente_id, personal_id | uuid | FK (personal = quien la hizo) |
| atendida_en | datetime | Índices (centro_id, atendida_en) y (paciente_id, atendida_en) |
| primera_vez | boolean | Primera atención de enfermería del año en el centro (nueva o repetida) |
| motivo 🔒, observaciones 🔒 | text | Nullable |
| presion_sistolica … talla | | Las mismas columnas de signos que `hcl_consultas` |
| receta_emitida_en | datetime | Nullable: cuándo se pidieron los medicamentos a la farmacia |
| created_at, updated_at | timestamp | |

| Tabla | Columnas |
|---|---|
| `hcl_enfermeria_procedimientos` | id, atencion_id (FK, cascada), tipo (`curacion`, `inyectable`, `nebulizacion`, `control_presion`, `retiro_puntos`, `toma_muestra`, `educacion`, `otro`; único por atención), timestamps |
| `hcl_enfermeria_medicamentos` | id, atencion_id (FK, cascada), orden, medicamento (150), cantidad (nullable), indicaciones 🔒 (dosis y vía), timestamps |
| `hcl_enfermeria_aclaraciones` 🔒 | id, atencion_id (FK, cascada), personal_id, texto 🔒, created_at |

Auditoría (Etapa 18): crear y editar atenciones y aclaraciones (solo nombres de campos) y `ver` (hcl_atenciones_enfermeria).

---

## Módulo Farmacia (`modulos/Farmacia/`, prefijo `far_`) — Etapa 9

Ninguna tabla se sincroniza todavía (sin 🔄). Ids UUID v7.

### `far_medicamentos`
Catálogo según la LINAME. Básico de fábrica (`MedicamentosSeeder`); la lista completa con `php artisan salud:liname archivo.csv`. No se borra: se desactiva.

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| codigo_liname | varchar(20) | Nullable, único |
| nombre_generico | varchar(120) | Único junto con concentración y forma |
| concentracion, forma_farmaceutica | varchar(60) | Vacío si no aplica |
| unidad | varchar(30) | Unidad de entrega: comprimido, frasco, ampolla… |
| stock_minimo | int | 0 = sin alerta |
| activo | boolean | |
| created_at, updated_at | timestamp | |

### `far_lotes`

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| centro_id | uuid | FK → centros |
| medicamento_id | uuid | FK → far_medicamentos |
| numero | varchar(40) | En mayúsculas. Único con centro, medicamento y vencimiento |
| vencimiento | date | Un lote vencido nunca se entrega |
| cantidad | int | Saldo actual; solo lo cambia `Inventario` |
| created_at, updated_at | timestamp | |

### `far_movimientos`
Kárdex: solo inserción (el modelo impide editar y borrar).

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| centro_id, medicamento_id, lote_id | uuid | FK |
| tipo | varchar(15) | `ingreso`, `dispensacion`, `ajuste`, `baja` |
| cantidad | int | Con signo: + entra, − sale |
| saldo_lote | int | Saldo del lote después del movimiento |
| motivo | varchar(200) | Nullable. Documento del ingreso o motivo del ajuste o la baja |
| dispensacion_id, receta_item_id | uuid | Nullable. En las entregas |
| user_id | bigint | FK → users. Nullable (datos iniciales) |
| created_at | timestamp | |

### `far_recetas`, `far_receta_items` y `far_dispensaciones`

| Tabla | Columnas |
|---|---|
| `far_recetas` | id, centro_id, paciente_id (FK), origen (`historia`, `papel`), receta_origen_id (uuid de `hcl_recetas`, único, **sin llave foránea**), prescriptor_id (FK → personal, nullable), prescriptor_nombre (receta en papel), emitida_en, estado (`pendiente`, `parcial`, `completa`, `cerrada`), cerrada_en, timestamps |
| `far_receta_items` | id, receta_id, orden, medicamento_texto (como lo escribió quien recetó), medicamento_id (FK, nullable: lo confirma farmacia), cantidad_prescrita (nullable), cantidad_entregada, indicaciones 🔒, timestamps |
| `far_dispensaciones` | id, receta_id, user_id, created_at. Sus lotes y cantidades están en `far_movimientos` |

Auditoría: catálogo y cambios de estado de las recetas (nombres de campos) y `ver` al abrir una receta.

---

## Módulo Odontología (`modulos/Odontologia/`, prefijo `odo_`) — Etapa 13
No se sincroniza: queda en el centro, como la historia clínica.

### `odo_atenciones` 🔒

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| centro_id, paciente_id, personal_id | uuid | FK. `personal_id`: el odontólogo |
| fecha | datetime | |
| primera_vez | boolean | Primera atención del año del paciente en el centro (SNIS) |
| motivo, observaciones | text 🔒 | Nullable |
| cariados, perdidos, obturados | tinyint | CPO-D, calculado al guardar (piezas permanentes; una pieza cuenta una vez: P > C > O) |
| cariados_temporales, extraccion_temporales, obturados_temporales | tinyint | ceo-d (piezas temporales: e > c > o) |
| timestamps | | |

### `odo_hallazgos` y `odo_procedimientos`

| Tabla | Columnas |
|---|---|
| `odo_hallazgos` | id, atencion_id (cascade), pieza (FDI 11–48 y 51–85), cara (`O`, `M`, `D`, `V`, `L`; null = toda la pieza), hallazgo (`caries`, `obturado`, `sellante` por cara; `ausente`, `extraccion`, `corona`, `endodoncia`, `fractura` por pieza). Único (atencion, pieza, cara) |
| `odo_procedimientos` | id, atencion_id (cascade), pieza (nullable), tipo (`examen`, `profilaxis`, `fluor`, `sellante`, `obturacion`, `exodoncia`, `destartraje`, `endodoncia`, `urgencia`, `otro`) |

Auditoría: altas y correcciones (nombres de campos) y `ver-odontologia` al abrir el odontograma de un paciente.

---

## Módulo Vacunas (`modulos/Vacunas/`, prefijo `vac_`) — Etapa 13

### `vac_esquema`
Esquema de vacunación de la instalación (`salud:pai`). El archivo que viene (`esquema-pai.csv`) es de referencia: revisarlo con el PAI.

| Columna | Tipo | Notas |
|---|---|---|
| id | bigint | PK |
| vacuna | varchar(20) | Código corto: `BCG`, `PENTA`, `SRP`… Único con `dosis` |
| vacuna_nombre | varchar(100) | |
| protege | varchar(200) | Nullable |
| dosis | tinyint | Número de dosis |
| etiqueta | varchar(40) | «1.ª», «Refuerzo 1», «Única» |
| edad_dias | smallint | Nullable: null = a demanda (sin edad) |
| edad_maxima_dias | smallint | Nullable |
| sexo | char(1) | Nullable (ambos) |
| orden | smallint | |

### `vac_dosis` 🔄
Dosis aplicadas (o copiadas del carnet físico). Sube al central y baja a los centros del **mismo municipio** (carnet compartido), sin `personal_id`.

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| centro_id | uuid | FK → centros: quien la registró |
| paciente_id | uuid | FK → pacientes |
| personal_id | uuid | Nullable, **sin llave foránea** (el personal de otro centro no está en la base local) |
| vacuna, dosis | varchar(20), tinyint | **Sin llave foránea** al esquema (catálogo de cada instalación) |
| fecha | date | |
| lote | varchar(30) | Nullable |
| externa | boolean | Aplicada en otro lugar: no cuenta en el reporte |
| deleted_at | timestamp | Anulación (solo el centro que la registró) |

---

## Módulo Referencias (`modulos/Referencias/`, prefijo `ref_`) — Etapa 13
Solo viajan la hoja y su respuesta, cifradas con la clave de la red; nunca la historia clínica.

### `ref_referencias` 🔄 🔒🌐
Es del centro de origen; baja solo al centro de destino (con su paciente).

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| centro_id | uuid | FK → centros: origen |
| paciente_id | uuid | FK → pacientes |
| personal_id | uuid | Nullable, sin llave. No se sincroniza |
| profesional | varchar(150) | Nombre y matrícula de quien refiere, para la hoja |
| centro_destino_id | uuid | FK → centros, nullable (destino de la red) |
| destino_externo | varchar(150) | Nullable (destino fuera de la red) |
| servicio_destino | varchar(100) | Nullable |
| prioridad | varchar(12) | `emergencia`, `urgente`, `programada` |
| fecha | datetime | |
| motivo, resumen, diagnostico, tratamiento | text 🔒🌐 | `motivo` obligatorio |
| diagnostico_codigo | varchar(7) | CIE-10, nullable |
| presion_sistolica, presion_diastolica, frecuencia_cardiaca, frecuencia_respiratoria, temperatura, saturacion, peso | | Nullable |
| consentimiento | boolean | El paciente aceptó que la hoja viaje |
| anulada_en | datetime | Nullable. Solo antes de que el destino la reciba |

### `ref_contrarreferencias` 🔄 🔒🌐
Es de quien la escribe (el destino, o el origen si el destino es externo); baja a los dos centros.

| Columna | Tipo | Notas |
|---|---|---|
| id | uuid | PK |
| referencia_id | uuid | FK → ref_referencias, único |
| centro_id | uuid | FK → centros: quien la registra |
| personal_id | uuid | Nullable, sin llave. No se sincroniza |
| profesional | varchar(150) | Nullable |
| recibida_en | datetime | Llegada del paciente al destino |
| respondida_en | datetime | Nullable |
| diagnostico_codigo | varchar(7) | Nullable |
| diagnostico, resumen, indicaciones | text 🔒🌐 | Nullable |

Auditoría: `ver` e `imprimir-referencia` al abrir o imprimir la hoja.

---

## Módulos futuros

Ver «Próximos pasos posibles» en `docs/ETAPAS.md`.
