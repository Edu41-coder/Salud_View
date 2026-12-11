# Etapas de desarrollo — Salud View

Primer módulo: **Citas**, con colas mixtas (en línea + presencial) y QR firmado. Segundo: **Historia Clínica** (Etapa 8). Tercero: **Farmacia** (Etapa 9). Después, **reportes para el SNIS** (Etapa 10), el **consolidado municipal** (Etapa 11), la **Historia Clínica v2** con enfermería (Etapa 12), la **Historia Clínica v3** (Etapa 13: tres módulos opcionales, Odontología, Vacunas y Referencias) y los **avisos por SMS o WhatsApp** (Etapa 14).
Estrategia: cada etapa deja algo **usable y demostrable**. A partir de la etapa 3 ya existe un sistema que un centro puede usar sin internet; las etapas 4 a 6 agregan los canales en línea, la 7 prepara el piloto, las 8 y 9 suman los módulos de historia clínica y farmacia, la 10 saca de ellos los reportes para el SNIS y la 11 los suma por municipio en el central.

**Estado (2026-12-10):** los tres módulos (Citas, Historia Clínica y Farmacia), sus reportes para el SNIS, el consolidado municipal, la Historia Clínica v2 (preconsulta de enfermería, control prenatal y crecimiento), los módulos de la Etapa 13 (Odontología, Vacunas y Referencias) y los avisos por SMS o WhatsApp (Etapa 14) están hechos y probados (241 pruebas). Lo abierto es el piloto en campo (Etapa 7) y las decisiones pendientes del final (hosting del central y qué canal de avisos contratar).

Estados: ⬜ pendiente · 🟨 en curso · ✅ terminado

| # | Etapa | Resultado demostrable | Estado |
|---|---|---|---|
| 0 | Fundamentos | Laravel funcionando con estructura modular, modos central/local y mapa de datos | ✅ |
| 1 | Núcleo y catálogos | Centros, servicios, personal, horarios, pacientes y usuarios con roles | ✅ |
| 2 | Agenda y cupos | Cupos generados desde los horarios y repartidos por canal | ✅ |
| 3 | Ventanilla y cola local | **Centro atendiendo sin internet:** ticket, pantalla, llamado | ✅ |
| 4 | QR firmado | Cita con QR validada en ventanilla sin internet | ✅ |
| 5 | Servidor central y sincronización | Local ↔ central con cortes de conexión simulados | ✅ |
| 6 | Reserva en línea | Paciente reserva por web y recibe su QR | ✅ |
| 7 | Piloto municipal | Instalado en un centro real con métricas | 🟨 |
| 8 | Historia Clínica | Consulta con signos vitales, CIE-10 y receta, ligada a la cita atendida | ✅ |
| 9 | Farmacia | Receta de la consulta entregada por lote (FEFO), con kárdex y alertas | ✅ |
| 10 | Reportes SNIS | Producción, morbilidad CIE-10, vigilancia semanal y movimiento de medicamentos, en pantalla y CSV | ✅ |
| 11 | Consolidado municipal | El central suma las cifras de los centros por municipio; rol del responsable municipal | ✅ |
| 12 | Historia Clínica v2 | Preconsulta de enfermería, control prenatal y crecimiento del niño con puntaje Z de la OMS; rol enfermería | ✅ |
| 13 | Historia Clínica v3 | Tres módulos opcionales: odontograma con CPO-D/ceo-d, carnet de vacunas (PAI) compartido en la red y referencia y contrarreferencia entre centros | ✅ |
| 14 | Avisos por SMS o WhatsApp | Confirmación y recordatorio de fichas, «faltan 3 turnos» y vacunas pendientes, con consentimiento, en una cola que funciona sin internet | ✅ |
| 15 | Historia Clínica v4: materno-infantil | Carnet perinatal (CLAP) con parto y puerperio, suplementos del menor de 5 años y próximos controles | ✅ |
| 16 | Reserva por promotor de salud | El promotor de una comunidad saca fichas para sus vecinos desde su celular | ⬜ |
| 17 | Idiomas originarios | Portal, ticket, pantalla y avisos en quechua, aymara y guaraní | ⬜ |
| 18 | Atención de enfermería | Atenciones propias de enfermería (curaciones, inyectables, nebulizaciones…) con sus reportes, y la cola del día para la preconsulta | ✅ |

## Tablas que agrega cada etapa

| Etapa | Dónde | Tablas |
|---|---|---|
| 0 | Laravel | Base `salud_view`; tablas internas (`users`, `sessions`, `jobs`, `cache`, `migrations`) |
| 1 | Núcleo | `centros`, `servicios`, `centro_servicio`, `consultorios`, `personal`, `pacientes`, roles (spatie), `auditoria`; `users` ampliada |
| 1 | Citas | `cit_horarios` |
| 2 | Citas | `cit_cupos`, `cit_feriados`, `cit_bloqueos` |
| 3 | Citas | `cit_citas`, `cit_turnos` |
| 4 | Citas | `cit_qr_usados`, `cit_claves_qr` (solo en el central) |
| 5 | Núcleo | `sync_outbox`, `sync_log`, `sync_conflictos`, `personal_access_tokens` (Sanctum) |
| 7 | Citas | `cit_encuestas` |
| 8 | Historia Clínica | `hcl_cie10`, `hcl_consultas`, `hcl_diagnosticos`, `hcl_recetas`, `hcl_receta_items`, `hcl_antecedentes`, `hcl_aclaraciones` |
| 9 | Núcleo | rol `farmacia` (migración para instalaciones en uso) |
| 9 | Farmacia | `far_medicamentos`, `far_lotes`, `far_movimientos`, `far_recetas`, `far_receta_items`, `far_dispensaciones` |
| 10 | — | Ninguna: los reportes salen de las tablas que ya existen |
| 11 | Núcleo | `cifras`; `users.ambito_departamento` y `ambito_municipio`; rol `municipio` |
| 12 | Núcleo | rol `enfermeria` (migración para instalaciones en uso) |
| 12 | Historia Clínica | `hcl_preconsultas`, `hcl_embarazos`, `hcl_controles_prenatales`, `hcl_controles_crecimiento`, `hcl_oms_referencia` |
| 13 | Odontología | `odo_atenciones`, `odo_hallazgos`, `odo_procedimientos` |
| 13 | Vacunas | `vac_esquema`, `vac_dosis` |
| 13 | Referencias | `ref_referencias`, `ref_contrarreferencias` |
| 14 | Núcleo | `notificaciones`; `pacientes.acepta_avisos` |
| 15 | Historia Clínica | `hcl_examenes_prenatales`, `hcl_partos`, `hcl_recien_nacidos`, `hcl_controles_puerperio`, `hcl_suplementos_esquema`, `hcl_suplementos`; `hcl_embarazos` (peso previo, talla, planeado) y `proximo_control` en los controles prenatales y de crecimiento |
| 18 | Historia Clínica | `hcl_atenciones_enfermeria`, `hcl_enfermeria_procedimientos`, `hcl_enfermeria_medicamentos`, `hcl_enfermeria_aclaraciones` |

Las tablas se crean con **migraciones** de Laravel en la etapa que las necesita, pero el mapa completo y sus relaciones se documentan desde la Etapa 0 en `docs/MODELO_DATOS.md`.

---

## Etapa 0 — Fundamentos ✅

**Objetivo:** dejar una base limpia, reproducible y preparada para módulos.

- Repositorio Git, archivo `LICENSE` (AGPL-3.0), `README.md` y `.gitignore` (excluyendo `.env` y claves).
- Instalación de Laravel. Como `composer create-project` exige una carpeta vacía, se instala en una carpeta temporal y luego se mueve aquí.
- Conexión a MariaDB de XAMPP (driver `mariadb`) y creación de la base `salud_view` con `utf8mb4`.
- `.env.example` con `SALUD_MODO`, `SALUD_CENTRO`, `SALUD_MODULOS`, `SALUD_QR_KEY` y `APP_TIMEZONE=America/La_Paz`.
- `config/salud.php` y el registro de rutas según el modo.
- **Estructura modular:** carpeta `modulos/`, autoload PSR-4 `Modulos\\`, un cargador que registra solo los módulos activos en `SALUD_MODULOS`, y el esqueleto vacío de `modulos/Citas/`.
- **Mapa de datos** en `docs/MODELO_DATOS.md`: todas las tablas del núcleo y del módulo Citas, con sus relaciones (incluido un esbozo de Historia Clínica y Farmacia, para que el núcleo ya las contemple).
- Tailwind + Alpine.js compilados con Vite (sin CDN) y layout base en español.
- Pruebas configuradas y un primer test que pase.

**Requisitos en la PC de desarrollo:** XAMPP con MySQL iniciado, Composer y **Node.js LTS** (solo para compilar los estilos).

**Terminado cuando:** la página de inicio carga en ambos modos, el módulo Citas se activa y desactiva desde `.env`, y `php artisan test` pasa.

**Resultado (2026-12-08):** Laravel 13.46 sobre MariaDB, 9 pruebas pasando (modos, configuración inválida, activación de módulos). Notas:
- El `.htaccess` de la raíz impide que Apache sirva `.env` y el código fuente desde `htdocs`.
- Por Apache en la subcarpeta `http://localhost/Salud_View/` Laravel responde 404: en desarrollo se usa `php artisan serve`; el VirtualHost que apunta a `public/` se documenta en la guía de instalación (Etapa 7).

## Etapa 1 — Núcleo y catálogos ✅

**Objetivo:** los datos maestros compartidos por todos los módulos, más los horarios del módulo Citas.

- **Núcleo** (UUID v7): `Centro` (código, nombre, municipio, departamento, nivel), `Servicio` (Medicina General, Pediatría, Odontología, Ginecología…), `Personal` (médicos y enfermeras), `Paciente` (CI + complemento + expedición, nombres, fecha de nacimiento, sexo, celular, idioma preferido).
- Usuarios con roles: `admin_central`, `admin_centro`, `admision`, `medico`, `pantalla`.
- Bitácora de auditoría (quién vio o cambió qué), preparada para los datos clínicos futuros.
- **Módulo Citas:** `Horario` (médico, servicio, días, hora de inicio y fin, duración de la atención).
- Inicio de sesión y pantallas de administración (CRUD) para el `admin_centro`.
- Seeders con un centro de ejemplo, 3 servicios, 4 médicos y 50 pacientes ficticios.

**Terminado cuando:** un administrador de centro puede dar de alta un médico con su horario y registrar un paciente.

**Resultado (2026-12-09):** 52 pruebas pasando, incluida la del flujo completo médico → horario → paciente. Decisiones tomadas:
- **Ingreso por nombre de usuario**, no por email (no todo el personal tiene correo). Límite de 5 intentos por minuto; una cuenta desactivada se expulsa aunque tenga la sesión abierta. Sin recuperación de contraseña por correo: la restablece el administrador del centro.
- **Roles con `spatie/laravel-permission`** (MIT). El administrador central gestiona centros, catálogo de servicios y cuentas de todos los centros; el administrador de un centro, solo los datos y cuentas de su centro, y no puede crear administradores centrales.
- **Pacientes compartidos entre centros**: los buscan admisión, médicos y el administrador del centro; los registran admisión y el administrador. Sin búsqueda solo se listan los últimos registrados, nunca toda la población.
- **Pacientes sin carnet** (niños, personas indocumentadas): reciben un código `SD-XXXX-XXXX`.
- **Auditoría** de altas, ediciones y consultas de pacientes, guardando solo los nombres de los campos cambiados.
- **Validación de horarios**: no se superponen para el mismo profesional ni el mismo consultorio (considerando la vigencia), y los cupos no superan las atenciones que caben en el horario.
- **Datos de demostración** (`php artisan migrate:fresh --seed`, solo fuera de producción): centro CS-001 con 3 servicios, 4 consultorios, 4 profesionales con horario de lunes a viernes, 50 pacientes y cuentas `admin`, `admin.centro`, `ventanilla`, `pantalla`, `dra.mamani`, `dr.condori`, `dra.vargas`, `dr.choque` (contraseña `salud2026`).

## Etapa 2 — Agenda y cupos ✅

**Objetivo:** convertir los horarios en cupos reservables.

- Comando `salud:generar-cupos` que crea los cupos de los próximos N días.
- Reparto por canal según la configuración de cada servicio:

  | Médico X, lunes | Cupos | Quién los controla |
  |---|---|---|
  | En línea (web/WhatsApp) | 8 | Servidor central |
  | Presencial (ventanilla) | 10 | Servidor local |
  | Emergencias / prioridad | 2 | Servidor local |

- Bloqueos: feriados nacionales y departamentales, vacaciones o ausencia de un médico.
- Hora de corte y job de **liberación**: los cupos `online` no confirmados pasan a `presencial`.
- Vista de agenda por servicio y médico.

**Terminado cuando:** se generan los cupos de una semana y la liberación funciona en las pruebas.

**Resultado (2026-12-09):** 70 pruebas pasando. Decisiones tomadas:
- **Ids deterministas (UUID v5)** para los cupos: el central y los centros generan los mismos cupos sin conexión, y regenerar no duplica.
- **Canales intercalados** a lo largo del horario (con 4/6/2 el patrón es presencial, en línea, presencial, prioridad…), para que los cupos en línea no se concentren al principio.
- **Feriados y ausencias se recalculan** sobre los cupos ya generados al crearlos o borrarlos; los reservados nunca se tocan (en la Etapa 3 habrá que avisar a esos pacientes).
- **Hora de corte diaria** (`SALUD_CITAS_HORA_CORTE`, 07:00 por defecto): desde ese momento los cupos en línea del día no reservados pasan a presencial. La regla solo depende del reloj, así que el central dejará de ofrecerlos a la misma hora (Etapa 6).
- Editar un horario rehace sus cupos futuros no reservados; eliminarlo los borra.
- **Tareas programadas:** `salud:generar-cupos` cada noche (00:30) y `salud:liberar-cupos` cada 5 minutos. En el servidor del centro debe correr `php artisan schedule:work` o una tarea del Programador de tareas de Windows (se documentará en la guía de instalación, Etapa 7). Si no corren, el administrador puede generar la agenda con un botón y la liberación se aplica igual cada vez que se genera.
- Feriados de Bolivia precargados (nacionales y departamentales, año actual y siguiente). Deben revisarse cada año: un decreto puede trasladarlos.

## Etapa 3 — Ventanilla y cola local (sin internet) ⭐ primer hito vendible ✅

**Objetivo:** reemplazar la fila de madrugada dentro del centro.

- **Ventanilla (`admision`):** buscar o registrar al paciente por CI → elegir servicio → asignar un cupo presencial → emitir el **turno** (`A-015`).
- **Ticket impreso** en impresora térmica de 58/80 mm (vía impresión del navegador, sin drivers especiales), con número, servicio, consultorio y hora estimada.
- **Pantalla de turnos (`pantalla`):** vista a pantalla completa para TV, con el turno actual y los siguientes por consultorio, y aviso por voz (Web Speech API del navegador, en español).
- **Consultorio (`medico`):** lista de espera y botones *llamar siguiente*, *volver a llamar*, *ausente* y *atendido*. *Atendido* emite el evento `CitaAtendida`, que usará el futuro módulo Historia Clínica.
- Prioridad para embarazadas, adultos mayores, personas con discapacidad y emergencias.
- Indicadores del día: atendidos, ausentes y tiempo promedio de espera.

Flujo del día, 100 % en la red local:

1. El paciente llega y la ventanilla escanea su QR o lo registra.
2. Recibe un ticket impreso con su número (`A-015`).
3. La pantalla del pasillo muestra los turnos y los anuncia por voz.
4. El médico llama al siguiente desde su PC.
5. Opcional, si hay conexión: un SMS o WhatsApp avisa "faltan 3 turnos" (etapa 6+).

**Terminado cuando:** con el cable de internet desconectado, un paciente pasa de la ventanilla a la pantalla y al consultorio sin errores.

**Resultado (2026-12-09):** 86 pruebas pasando, incluida la del flujo completo ventanilla → pantalla → consultorio (`TurnosTest`), y una prueba con el servidor real en la que ninguna página carga recursos externos. Decisiones tomadas:

- **Una cola por profesional** (`cit_turnos.personal_id`): cada médico llama solo a sus pacientes; la pantalla muestra todos los llamados del centro con su consultorio. El administrador del centro puede operar la cola de cualquier profesional.
- **Numeración por servicio y día** (`A-001`, `B-001`…), con el prefijo de «Servicios del centro». Dos ventanillas a la vez no repiten número: transacción con `lockForUpdate`, índice único y reintento.
- **Prioridad:** `nivel_prioridad` 2 = emergencia, 1 = embarazada, adulto mayor (60+, sugerido por la edad) o discapacidad, 0 = normal. Usa primero los cupos de prioridad y, si no quedan, los presenciales.
- La ventanilla solo asigna cupos de hoy de horarios que **todavía no terminaron**, y no da dos turnos activos del mismo servicio a la misma persona.
- **Cancelar** (solo en espera) devuelve el cupo a la agenda. Por eso `cit_citas.cupo_id` no es único: la exclusividad la asegura el estado del cupo.
- **Sin datos personales** en la pantalla del pasillo ni en el ticket: solo número, servicio y consultorio (hay una prueba que lo comprueba).
- **Pantalla:** consulta `/citas/pantalla/estado` cada 3 s. Anuncia con un timbre generado en el navegador y con voz en español **solo si el equipo tiene una voz instalada** (`localService`): las voces en línea del navegador necesitan internet. El sonido se activa con un clic, porque los navegadores lo exigen.
- **Ticket** para impresora térmica de 80 mm con la impresión del navegador (`window.print()`), con personas antes y hora aproximada (nunca antes de la hora de su cupo).
- **Consultorio:** *llamar al siguiente* no deja tener dos pacientes llamados a la vez. *Finalizar* emite `App\Events\CitaAtendida` (en el núcleo, para que Historia Clínica lo escuche sin conocer el módulo Citas).
- «Registrar paciente» acepta un parámetro `volver` (solo rutas internas) para regresar a la ventanilla con el paciente nuevo, sin que el núcleo conozca el módulo.
- Pendiente para la Etapa 7: probar con una impresora térmica y una TV reales, y configurar el navegador de la TV en modo quiosco.

## Etapa 4 — QR firmado ✅

**Objetivo:** validar citas sin conexión, sin posibilidad de falsificarlas y **sin exponer datos personales**.

- Formato: `SV1|cita_id|centro|fecha|hora|firma`. **El CI no va en el QR**: entra solo en el cálculo de la firma (ver CLAUDE.md).

  ```
  QR:     SV1|a3f9c2e1|CS-045|2026-12-15|08:30|K7pX2mQ9vL4nR8tY
  firma = HMAC( datos de la cita + CI )   ← el CI entra en el cálculo, pero no viaja en el QR
  ```

- Servicio `modulos/Citas/Services/Qr/`: firmar, validar y generar el código corto de respaldo.
- Gestión de claves por centro: generación, almacenamiento cifrado en el central, `SALUD_QR_KEY` en el local y procedimiento de rotación.
- Tabla `cit_qr_usados` para impedir que un QR se use dos veces.
- Ventanilla: campo de escaneo (lector USB), lectura con cámara (`html5-qrcode` local) e ingreso manual del código corto.
  - **Cita sincronizada:** muestra nombre y CI desde la base local para compararlos con el carnet.
  - **Cita no sincronizada:** pide escribir el CI del carnet físico y verifica la firma con él.
- Al validar, el QR se convierte directamente en un turno de la cola (se conecta con la etapa 3).
- Pruebas: QR válido, campo alterado, CI equivocado, otro centro, otra fecha, ya usado y clave equivocada.

| | CI a la vista | **CI dentro de la firma** ✅ elegido |
|---|---|---|
| Privacidad si alguien encuentra el QR | ❌ Ve el carnet | ✅ No ve nada personal |
| Funciona sin internet | ✅ | ✅ |
| Comprueba que la cita es de quien la presenta | Solo a ojo | ✅ Con la firma |
| QR más pequeño y fácil de leer | — | ✅ |

**Terminado cuando:** un QR generado se valida sin internet (con la cita sincronizada y sin sincronizar) y cualquier alteración se rechaza.

**Resultado (2026-12-09):** 103 pruebas pasando, entre ellas las siete exigidas en CLAUDE.md (`QrTest`) y los dos casos del criterio de terminado. Con el servidor real: reserva → comprobante con QR → validación → turno, y el segundo intento se rechaza («ya fue usado»). Decisiones tomadas:

- **Origen de los QR en esta etapa:** la ventanilla reserva citas para otro día (por teléfono o en persona) con los cupos presenciales y de prioridad, y entrega un comprobante de 80 mm con QR y código corto, sin nombre ni CI. La Etapa 6 reutiliza el mismo `ReservadorCitas`, que en el central solo asigna cupos en línea.
- **Documento en la firma:** CI + complemento, sin expedición, en mayúsculas y sin separadores (`7845123-1b` = `78451231B`); para quien no tiene CI, su código temporal `SD-…`.
- **Código corto** `XXXX-XXXX`: 40 bits de un HMAC distinto del de la firma, en el alfabeto de Crockford (sin I, L, O ni U); acepta minúsculas, sin guion y O por 0. Solo sirve para citas que ya están en la base local.
- **Cita no sincronizada:** se verifica con el CI escrito del carnet. Como el QR no dice el servicio, la ventanilla lo pregunta y elige al paciente local con ese CI (o lo registra y vuelve). La cita se crea con **el mismo id** del QR, en el cupo de esa hora si sigue libre o en el primer presencial disponible.
- **Claves:** en el local, `SALUD_QR_KEY` y `SALUD_QR_KEY_ANTERIOR` en `.env`; en el central, cifradas en `cit_claves_qr` (tabla del módulo, no de `centros`, para que el núcleo no conozca el QR). `php artisan salud:qr-clave` las genera, instala (`--clave=`) y rota; la anterior solo valida, nunca firma.
- **Uso único:** `cit_qr_usados` (PK `cita_id`) registra quién validó, si fue con QR o código corto, y si se escribió el CI. Además, una cita que ya no está reservada (presente, atendida, cancelada) se rechaza.
- **Lectura:** lector USB (actúa como teclado, el campo tiene el foco) o cámara con `html5-qrcode` 2.3.9 (Apache-2.0), en un archivo aparte de 370 kB que solo se descarga al pulsar «Usar cámara». El QR se dibuja en SVG con `chillerlan/php-qrcode` 5.0.5 (MIT/Apache-2.0), sin GD.
- **Límite del navegador:** la cámara solo funciona en `localhost` o con https. En la red del centro (http://192.168…) se usa el lector USB o el código corto; https local se evaluará en la Etapa 7.
- **Para el piloto (Etapa 7):** configurar los lectores USB con la distribución de teclado del equipo (español latinoamericano). Si no coincide, el lector escribe mal caracteres como `|`, `-` y `_`.
- Las citas reservadas entran a la cola por orden de llegada, igual que las demás. Si en el piloto hace falta respetar la hora reservada, se ajustará el orden de la cola.

## Etapa 5 — Servidor central y sincronización ✅

**Objetivo:** conectar los centros con el central sin depender de una conexión estable.

- API REST versionada (`/api/v1/sync`) con un token Sanctum por centro.
- `sync_outbox` en el local, con envío por lotes, reintentos con espera creciente e idempotencia por UUID. Es un servicio del **núcleo**, de modo que los módulos futuros lo reutilizan.
- Descarga de citas `online` futuras del centro; job programado cada pocos minutos y uno completo de noche.
- Comando `salud:sync`, panel de estado de sincronización (último envío, pendientes, errores) y registro de conflictos.
- Pruebas con cortes simulados: cambios hechos durante la desconexión que se reconcilian al volver.

**Terminado cuando:** dos instancias (central y local) intercambian datos correctamente tras cortes de conexión simulados.

**Resultado (2026-12-09):** 128 pruebas pasando. `DosInstanciasTest` levanta un central de verdad en otra base (`salud_view_test_central`) y lo conecta con el local a través del kernel HTTP: cambios hechos sin conexión que se envían al volver, una cita en línea que baja, se canjea con QR y sube como atendida, un cambio concurrente que ambos lados resuelven igual y una respuesta perdida que se reenvía sin duplicar. Decisiones tomadas:

- **Núcleo genérico:** `app/Sync` (`RegistroSync`, `BandejaSync`, `ReceptorSync`, `EmisorBajada`, `ClienteSync`, `Sincronizador`). Cada módulo declara sus tablas con `EntidadSync` desde su ServiceProvider (dirección, orden, columnas excluidas, adjuntos y efectos al aplicar); el núcleo no conoce los módulos.
- **Bandeja sin datos:** `sync_outbox` guarda solo entidad, id y versión. Los datos se leen al enviar, así un registro editado diez veces viaja una sola vez y nunca se copian datos personales a otra tabla.
- **`sincronizado_en`** = el `updated_at` de la última versión acordada con el otro lado. Hay cambios pendientes si `updated_at` es posterior o si la fila está en la bandeja.
- **Conflictos:** si solo un lado cambió, se aplica la versión más nueva. Si cambiaron los dos, gana el dueño (`origen`), y el perdedor recibe los datos ganadores y los adopta, de modo que ambos convergen. `sync_conflictos` guarda solo los nombres de los campos.
- **Ids deterministas sin conexión:** centros, servicios y feriados usan UUID v5 de su clave natural. Los pacientes con CI usan un id derivado por HMAC con `SALUD_RED_CLAVE` (igual en toda la red), así dos centros que registran a la misma persona sin conexión crean el mismo registro, y el id no revela el CI. Límite: los pacientes sin CI aún pueden duplicarse entre centros; si falta la clave, el duplicado queda como conflicto `duplicado`.
- **Cupos:** no se sincronizan como tabla. Ambos lados los generan igual (UUID v5); el cupo viaja como adjunto de su cita y su estado se deriva de ella. Un horario recibido en el central regenera sus cupos; un bloqueo recibido aplica `AplicadorBloqueos`.
- **API v1:** solo existe en el central (404 en el local, incluso sin token). Un token Sanctum por centro (`php artisan salud:sync-token CS-001`, `--revocar`); un centro solo escribe filas de su `centro_id` y no puede borrar pacientes compartidos. La API recibe las filas tal cual (sin `TrimStrings` ni `ConvertEmptyStringsToNull`).
- **Programación:** `salud:sync` cada 2 minutos y `salud:sync --completo` a las 22:30, solo en modo local y si `SALUD_SYNC_URL` y `SALUD_SYNC_TOKEN` están configurados. Reintentos con espera creciente (1, 2, 4… hasta 60 minutos). El cursor de bajada solo avanza sin errores y repite 120 s para no perder cambios simultáneos.
- **Privacidad:** los errores se guardan como código (`sql-1062`), nunca con el mensaje de la base, que puede contener datos personales. El panel avisa si la URL del central no usa https.
- Dependencia nueva: `laravel/sanctum` 4.5 (MIT).

## Etapa 6 — Reserva en línea ✅

**Objetivo:** que el paciente obtenga su ficha sin ir a hacer fila.

- Portal web liviano y adaptado a celular: CI + fecha de nacimiento → centro → servicio → cupo disponible → confirmación.
- Comprobante con QR y código corto, descargable como imagen o PDF.
- Mis citas: consultar y cancelar (el cupo cancelado se libera).
- Protección contra abuso: límite de citas activas por CI, *rate limiting* y captcha propio (sin servicios externos).
- Preparación de canales futuros a través de una interfaz `CanalNotificacion` intercambiable:

  | Canal | Necesita | Para quién |
  |---|---|---|
  | Web / WhatsApp | Internet del paciente | Zonas urbanas |
  | SMS | Señal de celular básica | Periurbano y rural |
  | Llamada a una central o al centro | Teléfono | Adultos mayores |
  | Promotor de salud | Reserva en nombre del paciente | Comunidades rurales |
  | Ventanilla | Nada | Todos (cupos presenciales) |

**Terminado cuando:** un paciente reserva desde el celular, la cita se sincroniza al centro y se valida en ventanilla.

**Resultado (2026-12-09):** 140 pruebas pasando. `DosInstanciasTest::test_un_paciente_reserva_en_el_portal_y_se_valida_en_la_ventanilla` recorre el criterio completo: registro y reserva en el portal del central, bajada al centro, validación del QR en ventanilla sin conexión (turno `A-001`) y subida del estado. Con el servidor real (modo central): pregunta → registro → centro → servicio → horario → comprobante con QR, imagen PNG y «Mis fichas». Decisiones tomadas:

- **Portal en `/ficha`**, solo en el servidor central (404 en los centros, con `SoloCentral`). Rutas en `modulos/Citas/routes/portal.php`; lógica en `Services/Portal` (`ReservaEnLinea`, `SesionPortal`). Usa el mismo `ReservadorCitas`, que en el central solo asigna cupos en línea y, desde la hora de corte, ya no ofrece los de hoy.
- **Identificación:** CI (+ complemento) y fecha de nacimiento. «No existe» y «la fecha no coincide» siguen el mismo camino (el formulario de registro), para no revelar quién está registrado; registrarse sobre un carnet que ya existe se rechaza con un mensaje genérico.
- **Paciente nuevo:** sus datos quedan cifrados en la sesión y el registro se crea junto con la primera ficha, en el centro elegido, con el id derivado del CI (`SALUD_RED_CLAVE`): el mismo que le daría cualquier centro. Pide aceptar el uso de los datos. Sin carnet (niños sin CI) se saca la ficha en ventanilla.
- **Riesgo conocido:** alguien que conozca el CI y la fecha de nacimiento de otra persona puede ver y cancelar sus fichas en línea. El QR no le sirve: solo vale con el carnet físico. Quien se registra con datos falsos se detecta en ventanilla al comparar el carnet con el nombre que muestra la validación.
- **Protección contra abuso:** captcha propio (suma o resta en palabras, un solo uso, mínimo 2 s; `App\Support\Captcha`), campo trampa, 5 intentos fallidos por carnet cada 15 min (la llave es un HMAC, el CI no queda en la caché), límites por IP generosos (muchos celulares comparten la IP del operador) y un máximo de fichas pendientes por persona (`SALUD_CITAS_MAX_ACTIVAS`, 3). El captcha frena robots genéricos, no un ataque dirigido; si hiciera falta, se puede cambiar por otro sin tocar el portal.
- **Cancelar:** desde el portal solo las fichas sacadas en línea y antes de su hora; el cupo vuelve a estar libre y la cancelación baja al centro con la sincronización. Las de ventanilla las maneja el centro.
- **Comprobante:** página para el celular con QR, código corto y datos de la cita, sin nombre ni CI. «Descargar imagen» convierte en el navegador un SVG del servidor en PNG (sin librerías); «Imprimir o guardar como PDF» usa la impresión del navegador. Se evitó una librería de PDF en el servidor.
- **Avisos:** interfaz `App\Notificaciones\CanalNotificacion` y `Notificador` en el núcleo; los canales se activan con `SALUD_NOTIFICACIONES`. Los canales y la cola llegaron en la Etapa 14. El texto del aviso no lleva nombre ni CI; un canal que falla no impide la reserva y se registra sin datos.
- Las reservas por teléfono y por promotor de salud siguen entrando por la ventanilla (`CanalOrigen::Telefono` y `Promotor`), con cupos presenciales.

## Etapa 7 — Piloto municipal 🟨

**Objetivo:** tener una referencia real para vender a otros municipios.

- Guía de instalación del servidor local (paso a paso para un técnico municipal) y script de respaldo diario de la base de datos.
- Hardware mínimo por centro: PC o mini-PC, router, impresora térmica de tickets, TV como pantalla y lector USB de QR.
- Manuales cortos por rol (ventanilla, médico, administrador) y capacitación.
- Medición antes y después: tiempo de espera, fichas emitidas, inasistencias y satisfacción.
- Informe del piloto para presentar a otros municipios y a la SEDES.

**Estado (2026-12-09): listo para salir a campo.** Lo que se puede hacer desde el código está hecho y probado (153 pruebas). Falta lo que solo se hace en el centro real: elegir el centro con el municipio, la línea base, la instalación, la capacitación, las ocho semanas de uso y el informe.

Hecho:

- **Guía de instalación** para el técnico municipal ([docs/INSTALACION.md](INSTALACION.md)): hardware mínimo, XAMPP como servicio, base con usuario propio y root con contraseña, VirtualHost fuera de htdocs (`C:\SaludView`), `.env` de producción, Programador de tareas de Windows (`schtasks` cada minuto, como SYSTEM), TV en modo quiosco con sonido, impresora térmica sin diálogo (`--kiosk-printing`), lector USB (distribución de teclado), sobre de claves, verificación final, actualización y problemas frecuentes.
- **Respaldo diario cifrado** (`salud:respaldo` a las 23:00): mysqldump → gzip → AES-256-GCM por bloques de 1 MiB con número de bloque y marca de final autenticados (un archivo alterado, reordenado o cortado no se descifra). Clave propia `SALUD_RESPALDO_CLAVE`, distinta de `APP_KEY`, que se guarda en papel; retención de 30 días que siempre conserva el último; `salud:restaurar` (o `--descifrar-en`). Probado con una restauración real en una base aparte. Se usó openssl porque el PHP de XAMPP no trae sodium.
- **`salud:verificar`**: revisión de la instalación con «bien / revisar / falla» (PHP, `APP_DEBUG`, claves, migraciones, centro, latido del programador de tareas, último respaldo, carpeta de respaldos, sincronización y https, espacio en disco; los módulos agregan las suyas, como la clave de los QR).
- **`salud:usuario`**: crea la primera cuenta de una instalación nueva (antes solo existían las de demostración). Pide la contraseña oculta.
- **Indicadores** (Citas → Indicadores; admin del centro, o el central eligiendo centro): fichas emitidas y atendidas, no presentados, espera media, mediana y percentil 90, inasistencia a reservas, satisfacción, por canal y por servicio, por día; descarga CSV para Excel (`;`, coma decimal y BOM).
- **Encuesta de satisfacción anónima** para una tablet de la sala de espera (4 caritas, rol pantalla), que se sincroniza al central.
- **Manuales por rol** ([ventanilla](manuales/VENTANILLA.md), [consultorio](manuales/CONSULTORIO.md), [administrador](manuales/ADMINISTRADOR.md)) con los textos reales de las pantallas.
- **Plan del piloto** ([docs/piloto/PLAN_PILOTO.md](piloto/PLAN_PILOTO.md)): cronograma de 12 semanas, indicadores con la misma definición antes y después, muestreo de la línea base con [planilla](piloto/planilla-linea-base.csv) sin nombres, criterios de éxito propuestos, capacitación por rol y riesgos. [Plantilla del informe](piloto/INFORME_PLANTILLA.md) para el municipio y la SEDES.
- **Privacidad en los logs:** los errores de base de datos se registran sin los valores de la consulta (antes podían dejar un CI o un nombre en `laravel.log`).

Decisiones:

- **https en la red del centro:** no por ahora. Exigiría instalar un certificado propio en cada equipo; la cámara no hace falta porque se usa el lector USB o el código corto. Se reevaluará si un centro necesita validar con celulares.
- **Instalación fuera de htdocs** (`C:\SaludView` con VirtualHost), en lugar de la subcarpeta de desarrollo.
- **Paquete de instalación** con `vendor/` y `public/build/` incluidos: en el centro no se instalan Composer, Node ni Git.

Pendiente en campo (no se puede adelantar desde el código):

- [ ] Elegir el centro piloto con el municipio y acordar los criterios de éxito.
- [ ] Línea base de dos semanas con la planilla.
- [ ] Instalación con la guía y prueba con impresora térmica, TV y lector reales.
- [ ] Capacitación por rol y ocho semanas de uso, con visitas de seguimiento.
- [ ] Informe con la plantilla y presentación al municipio y a la SEDES.
- [ ] Decisiones pendientes de abajo: hosting del central y proveedor de SMS o WhatsApp.

---

## Etapa 8 — Historia Clínica (primera versión) ✅

**Objetivo:** que el profesional registre la consulta en el mismo sistema que la cola, sin papel, y que la historia del paciente esté a mano en la siguiente atención. Segundo módulo vendible (`SALUD_MODULOS=citas,historia`).

**Resultado (2026-12-09):** 166 pruebas pasando (11 del módulo, una de integración Citas ↔ Historia y las pantallas nuevas en `PantallasTest`).

Hecho:

- **Módulo `modulos/HistoriaClinica`** (`Modulos\HistoriaClinica`, tablas `hcl_`, vistas `historia::`, rutas `/historia`), activable por centro con `historia` en `SALUD_MODULOS`.
- **Consulta:** signos vitales (con IMC), motivo, enfermedad actual, examen físico, diagnósticos CIE-10 (principal, presuntivo o definitivo), plan y receta. Borrador → **cerrada** (firmada con nombre y hora, ya no cambia) → **aclaraciones** del autor, según la Norma Técnica del Expediente Clínico. Un borrador se puede descartar (queda marcado como eliminado, no se borra).
- **Primera consulta del año** en el centro (nueva o repetida, como pide el SNIS) calculada sola.
- **Antecedentes** personales, familiares y **alergias**, que se muestran en rojo en cada consulta.
- **Catálogo CIE-10:** uno básico (unos 140 diagnósticos frecuentes del primer nivel, descripciones propias) y `salud:cie10 archivo.csv` para cargar el oficial completo (`;`, `,` o tabulador, UTF-8 o Excel, códigos con o sin punto; agrega y actualiza, nunca borra). Búsqueda por código o por palabras, en el servidor local. `salud:verificar` avisa si solo está el básico.
- **Receta** imprimible en A5 (centro, paciente, medicamentos, firma y matrícula). Al cerrar la consulta se emite `App\Events\RecetaEmitida` (la recibe Farmacia, Etapa 9).
- **Vínculo con Citas sin conocerse:** el consultorio muestra «Historia clínica ↗» para el paciente en atención (registro del núcleo `App\Support\AccionesPaciente`) y, al finalizar, el evento `CitaAtendida` (que ahora también lleva el servicio) vincula la consulta escrita hoy con la cita o deja un borrador pendiente en «Consultas sin cerrar».
- **Acceso:** solo profesionales del centro (rol médico con su ficha de personal activa); cerradas visibles para todos ellos, borradores solo para su autor. Ventanilla, pantalla y administración no la ven. El menú de inicio muestra cada módulo solo a quien puede usarlo (`MenuModulos::registrar(..., $permiso)`).
- **Privacidad:** textos clínicos, indicaciones de la receta, antecedentes y aclaraciones cifrados con `APP_KEY` (cast `encrypted`). Abrir una historia, una consulta o imprimir una receta queda en la auditoría (quién, qué y cuándo, sin contenido).
- [Manual de la historia clínica](manuales/HISTORIA_CLINICA.md); guía de instalación con el catálogo CIE-10 y la `APP_KEY` en el sobre de claves.

Decisiones:

- **La historia clínica no se sincroniza con el central.** Queda en el servidor del centro (que custodia el expediente) y viaja solo en los respaldos cifrados. Además, los textos están cifrados con la `APP_KEY` de cada instalación, distinta en el central. Compartir la historia entre centros (referencia y contrarreferencia) necesita su propio diseño: consentimiento, qué se comparte y con qué clave.
- **Signos vitales como columnas de la consulta** (no una tabla aparte): una toma por consulta. Si enfermería registra la preconsulta por separado, se separará.
- **Medicamento como texto libre**, con `codigo_liname` vacío hasta que Farmacia traiga el catálogo LINAME.
- **Rol médico para todos los profesionales que atienden** (también enfermería y odontología): no se agregó un rol nuevo. (Etapa 12: enfermería tiene ahora su propio rol.)

Pendiente (siguientes versiones del módulo):

- [ ] Morbilidad del centro para el administrador (diagnósticos más frecuentes, consultas nuevas y repetidas por edad y sexo, sin nombres) y reportes SNIS.
- [x] Preconsulta de enfermería, control prenatal y crecimiento del niño (Etapa 12). Falta el odontograma.
- [ ] Referencia y contrarreferencia entre centros.
- [ ] Revisar con el equipo médico del piloto los campos y el catálogo CIE-10 oficial que usa el SEDES.

---

## Etapa 9 — Farmacia (primera versión) ✅

**Objetivo:** cerrar el circuito consulta → receta → entrega en el mismo sistema, con existencias por lote y vencimiento que el centro pueda mostrar al municipio. Tercer módulo vendible (`SALUD_MODULOS=citas,historia,farmacia`).

**Resultado (2026-12-09):** 175 pruebas pasando (8 del módulo y las pantallas de farmacia en `PantallasTest`).

Hecho:

- **Módulo `modulos/Farmacia`** (`Modulos\Farmacia`, tablas `far_`, vistas `farmacia::`, rutas `/farmacia`), activable con `farmacia` en `SALUD_MODULOS`.
- **Rol `farmacia`** en el núcleo (asignable por el administrador del centro); el administrador del centro también opera la farmacia. Las instalaciones en uso lo reciben con `php artisan migrate`. Farmacia puede buscar pacientes (no registrarlos).
- **Catálogo de medicamentos** según la LINAME: básico de fábrica (unos 40 del primer nivel, sin códigos) y `salud:liname archivo.csv` para cargar la lista completa (agrega y actualiza, nunca borra). Stock mínimo por medicamento.
- **Ingresos por lote** con documento de respaldo (nota de remisión de la CEASS, compra, donación); no se ingresan lotes vencidos.
- **Kárdex** (`far_movimientos`, solo inserción): ingresos, entregas, ajustes por inventario físico y bajas, con usuario, motivo y saldo del lote.
- **Recetas por entregar:** las de la historia clínica llegan solas (`RecetaEmitida`, que ahora trae los medicamentos para que Farmacia no lea tablas de otro módulo) con el medicamento del catálogo sugerido por código o por nombre; también recetas en papel. Entrega **FEFO** (primero el lote que vence antes; nunca un vencido), por partes si falta stock, o cierre sin completar. Indicaciones cifradas; ver una receta queda en la auditoría.
- **Resumen:** recetas del mes, porcentaje entregado completo, unidades entregadas y alertas (bajo el mínimo, por vencer en 90 días —`SALUD_FARMACIA_DIAS_ALERTA`—, vencidos por dar de baja). `salud:verificar` avisa si hay lotes vencidos con saldo.
- [Manual de farmacia](manuales/FARMACIA.md); guía de instalación con el catálogo y el rol.

Decisiones:

- **Sin precios ni cobros:** en el SUS los medicamentos se entregan sin costo. Si un cliente lo necesita (cajas de salud), se agregará.
- **Catálogo y stock mínimo por instalación** (cada centro tiene su servidor); los lotes y movimientos llevan `centro_id`.
- **Sin sincronización todavía:** el consolidado municipal de existencias (lotes y movimientos, sin datos de pacientes) es el siguiente paso natural.
- **El medicamento recetado sigue como texto en la historia clínica**; farmacia confirma a qué medicamento del catálogo corresponde al entregar.

Pendiente:

- [x] Consolidado de existencias y consumo en el central para el municipio (Etapa 11: viajan cifras, no lotes ni movimientos).
- [ ] Pedido a la CEASS a partir del consumo promedio y el stock mínimo.
- [ ] Que el médico elija del catálogo de farmacia al recetar (con existencias a la vista), sin acoplar los módulos.
- [ ] Revisar con el responsable de farmacia del piloto el formato oficial de la LINAME y del informe de movimiento de medicamentos.

---

## Etapa 10 — Reportes para el SNIS ✅

**Objetivo:** que el centro saque de Salud View los informes que hoy arma a mano para el SNIS, la red de salud y el municipio, sin exponer datos de pacientes. Es lo que más pesa al venderlo a municipios y SEDES.

**Resultado (2026-12-09):** 192 pruebas pasando (16 nuevas: semana epidemiológica y grupos de edad, reportes clínicos y movimiento de medicamentos, más las pantallas en `PantallasTest`).

Hecho:

- **Núcleo:** registro `App\Support\Reportes` (cada módulo registra los suyos con la habilidad del Gate que hace falta) y página **Reportes** en el menú, que muestra solo los que el usuario puede ver. Piezas comunes: `App\Enums\GrupoEtario` (grupos de edad del SNIS, edad a la fecha de la atención), `App\Support\SemanaEpidemiologica` (domingo a sábado; la semana 1 contiene el 4 de enero), `App\Support\Periodo` (por defecto el mes en curso, máximo un año), `App\Support\Csv` (punto y coma, coma decimal, BOM, sin fórmulas) y el componente `x-periodo`. Los indicadores de Citas también aparecen en la página.
- **Historia Clínica** (`Services/ReportesClinicos`, Gate `historia.reportes`: profesionales y administrador del centro):
  - **Producción de consulta externa:** nuevas (primera del año en el centro) y repetidas por grupo de edad y sexo, por servicio y por profesional.
  - **Morbilidad CIE-10:** diagnósticos de más a menos frecuentes por grupo de edad y sexo; solo el principal o también los secundarios. En pantalla los 20 primeros; el CSV, todos.
  - **Vigilancia epidemiológica semanal:** EDA, IRA, neumonía, dengue, Chagas, malaria, tuberculosis y otros eventos, con sus rangos CIE-10 en `modulos/HistoriaClinica/config/historia.php`. Una consulta con dos códigos del mismo evento cuenta una vez.
  - Solo cuentan consultas **cerradas** (ni borradores ni descartadas). Nunca leen los textos clínicos ni nombres de pacientes.
- **Farmacia** (`Services/ReporteMovimiento`, pestaña «Movimiento mensual»): saldo inicial, ingresos, entregas, ajustes, bajas y saldo final por medicamento, sacados del kárdex; consumo promedio mensual y meses de existencia; recetas del periodo por estado y origen; **demanda insatisfecha** (lo no entregado en recetas cerradas y lo pendiente).
- Los CSV de Citas usan ahora el mismo `Csv`. Datos de demostración con consultas breves para que los reportes tengan cifras.
- Manuales de historia clínica, farmacia y administrador con la sección de reportes.

Decisiones:

- **Cada módulo calcula sus reportes** sobre sus propias tablas; el núcleo solo los lista. Así se respeta que ningún módulo lea tablas de otro.
- **Solo cifras.** El administrador del centro ve los reportes clínicos (cifras agregadas), pero sigue sin ver la historia clínica.
- **Sin tablas nuevas:** todo sale de lo que ya se registra; no hay que migrar nada.
- **Grupos de edad y eventos de vigilancia en un solo lugar** (`GrupoEtario` y la configuración del módulo), para ajustarlos al formulario vigente sin tocar la lógica.

Pendiente:

- [ ] Revisar con el estadístico de la red del piloto los grupos de edad, la lista de eventos de vigilancia y el formato de los formularios vigentes del SNIS (301, 302) y del informe de movimiento de medicamentos.
- [ ] Imprimir los reportes en el formato del formulario oficial (hoy: pantalla y CSV).
- [x] Control prenatal y crecimiento (Etapa 12). Faltan vacunas y prestaciones del SUS.
- [x] Reportes consolidados de varios centros en el central (Etapa 11).

---

## Etapa 11 — Consolidado municipal ✅

**Objetivo:** que el municipio que paga varios centros vea en un solo lugar cuánto atienden, de qué se enferma su población y cómo están los medicamentos, sin recibir ningún dato de pacientes.

**Resultado (2026-12-09):** 198 pruebas pasando (`ConsolidadoTest`, y en `DosInstanciasTest` las cifras viajan por la API real y se reemplazan sin duplicar).

Hecho:

- **Cifras en cada centro:** tabla `cifras` (centro, reporte, periodo, conteos en JSON). `salud:cifras` (cada noche a las 22:15, antes de la sincronización completa) recalcula los 2 últimos meses y las 3 últimas semanas epidemiológicas, porque las consultas y las entregas se cierran días después. Ids UUID v5 de centro, reporte y periodo: recalcular reemplaza, no duplica. Suben al central como una tabla más (orden 90).
- **Reportes consolidables:** `Reportes::registrarConsolidado()` con un generador de cifras **sumables** (mapas por clave) y la vista del módulo. Historia Clínica aporta producción, morbilidad (diagnóstico principal) y vigilancia semanal; Farmacia, el movimiento de medicamentos. Sin nombres de profesionales.
- **Consolidado en el central** (`/consolidado`, solo en el central): suma por municipio o departamento, detalle **por centro** (producción, primeras causas, casos de vigilancia por centro, saldo y meses de existencia de cada medicamento en cada centro, para redistribuir) y **completitud**: qué centro mandó qué y cuándo, con aviso de los que faltan.
- **Rol `municipio`** (responsable municipal de salud): cuenta del central sin centro, con su departamento y municipio; ve solo esos centros, aunque pida otros. La crea el administrador central desde Usuarios o con `salud:usuario --rol=municipio --departamento=LP --municipio="La Paz"`. El administrador central ve todo y filtra por departamento y municipio.
- [Manual del responsable municipal](manuales/MUNICIPIO.md); guía de instalación, modelo de datos, manuales y CLAUDE.md actualizados. Cuenta de demostración `municipio`.

Decisiones:

- **Viajan cifras, no registros.** La historia clínica sigue sin salir del centro; al central llegan solo conteos agregados. Es lo mismo que el centro ya entrega al SNIS, pero sin transcribir.
- **El centro calcula, el central suma.** El central no necesita los datos de origen y cada centro sigue siendo dueño de sus números; el formato es genérico para que cualquier módulo futuro sume sus reportes sin tocar la sincronización.
- **Por municipio, como figura en la ficha del centro.** No hay catálogo oficial de municipios todavía: el ámbito compara el texto de `centros.municipio`.
- **Sin CSV del consolidado en esta versión:** cada centro ya exporta el suyo.

Pendiente:

- [ ] Exportar el consolidado a Excel e imprimirlo.
- [ ] Catálogo oficial de municipios (códigos INE) en lugar del texto libre.
- [ ] Indicadores de Citas en el consolidado (espera, inasistencias), que hoy el central calcula por centro con las citas sincronizadas.
- [ ] Ocultar o agrupar cifras muy pequeñas en reportes que se publiquen (riesgo de identificar a alguien en un centro pequeño).
- [ ] Revisar con el municipio del piloto qué indicadores le sirven para decidir (y cuáles pide su POA).

---

## Etapa 12 — Historia Clínica v2: enfermería, control prenatal y crecimiento ✅

**Objetivo:** que enfermería trabaje en el mismo sistema que el médico (signos antes de la consulta y los programas que lleva: control prenatal y crecimiento del menor de 5 años), y que esas prestaciones salgan en los reportes del SNIS y en el consolidado municipal.

**Resultado (2026-12-09):** 209 pruebas pasando (`ProgramasEnfermeriaTest` y las pantallas de enfermería en `PantallasTest`).

Hecho:

- **Rol `enfermeria`** en el núcleo (asignable por el administrador del centro; las instalaciones en uso lo reciben con `php artisan migrate`). Entra a la historia clínica con su ficha de personal activa en el centro, busca pacientes y registra preconsulta, control prenatal y crecimiento, pero **no lee ni escribe las consultas médicas** (Gate `historia.consultas`, solo médicos). Ve los reportes del módulo.
- **Preconsulta** (`hcl_preconsultas`): presión, frecuencias, temperatura, saturación, peso, talla y una nota cifrada. Sus signos **pasan solos** a la consulta que el médico abra ese día para el paciente (o a la que se cree al finalizar la cita en el consultorio), sin pisar lo que el médico ya escribió; la consulta muestra de quién vienen. Lista «Preconsultas de hoy» en el inicio de la historia.
- **Control prenatal** (`hcl_embarazos`, `hcl_controles_prenatales`): captación con FUM o FPP (FPP = FUM + 280 días), fórmula obstétrica, riesgo y factores de riesgo (cifrados); controles numerados con edad gestacional calculada, peso, presión (en rojo desde 140/90), altura uterina, frecuencia cardiaca fetal, presentación, movimientos, edema y sulfato ferroso; cierre con desenlace. Un embarazo en curso por paciente, solo pacientes de sexo femenino.
- **Crecimiento del menor de 5 años** (`hcl_controles_crecimiento`): peso, longitud o talla y perímetro cefálico, con **puntaje Z** de peso para la edad, talla para la edad y peso para la talla por el método LMS de la OMS (corrección de 0,7 cm si se midió de pie antes de los 2 años o acostado después, y la corrección de la OMS más allá de ±3 DE en los indicadores de peso). Clasificación (desnutrición aguda moderada y grave, sobrepeso, obesidad, talla baja, bajo peso) y **gráficas** con las curvas −3, −2, 0, +2 y +3 DE.
- **Tablas de la OMS** (`hcl_oms_referencia`): no vienen con el sistema; se importan con `salud:oms` (tablas expandidas de la OMS o un CSV propio `indicador;sexo;x;l;m;s`). Sin ellas los controles se guardan sin puntaje y `salud:verificar` avisa.
- **Reporte «Control prenatal y crecimiento»** (pantalla y CSV): controles prenatales, primeros controles (y cuántos antes del 5.º mes, configurable en `historia.prenatal_precoz_dias`), embarazadas con 4.º control, sulfato ferroso, alto riesgo y edad de la madre; controles de crecimiento nuevos y repetidos por edad (< 1, 1, 2 a 4 años) y estado nutricional. También **consolidable** (`historia.programas`) en el central.
- Datos de demostración: cuenta `enf.ticona`, dos embarazos en control, dos niños con controles y una preconsulta de hoy.
- [Manual de enfermería](manuales/ENFERMERIA.md); manual de la historia clínica, guía de instalación (tablas de la OMS), modelo de datos y CLAUDE.md actualizados.

Decisiones:

- **Rol propio para enfermería** (en la Etapa 8 se había dejado a todos con el rol médico): la Norma del Expediente Clínico reserva la consulta médica a quien la firma, y enfermería necesita otra pantalla de inicio.
- **La preconsulta es una tabla aparte** (lo previsto en la Etapa 8), con la consulta vinculada: así queda quién tomó los signos y a qué hora.
- **Las tablas de la OMS se importan, no se incluyen:** son datos de referencia clínica y deben venir de la fuente oficial; el sistema no inventa valores.
- **Nada de esto se sincroniza**, como el resto de la historia: al central llegan solo las cifras del reporte.

Pendiente:

- [x] Odontograma y vacunas (PAI): Etapa 13. Falta: suplementos del menor de 5 años (hierro, vitamina A, chispitas).
- [ ] Carnet perinatal (CLAP) completo, parto y puerperio; alertas de próxima cita del control.
- [x] Referencia y contrarreferencia entre centros: Etapa 13.
- [ ] Revisar con enfermería del piloto los campos y los indicadores del SNIS de los programas.

---

## Etapa 13 — Historia Clínica v3: odontología, vacunas y referencias ✅

**Objetivo:** sumar tres prestaciones que piden los centros de primer nivel (odontología, el esquema del PAI y la referencia a un hospital) **sin agrandar la historia clínica**: cada una es un módulo propio que se activa o se quita en `SALUD_MODULOS` sin tocar los demás.

**Resultado (2026-12-09):** 229 pruebas pasando (`OdontologiaTest`, `VacunasTest`, `ReferenciasTest` y las pantallas de la etapa en `PantallasTest`).

Hecho:

- **Tres módulos independientes** (`odontologia`, `vacunas`, `referencias`, tablas `odo_`, `vac_`, `ref_`). Ninguno importa clases de otro: entran al menú, a los reportes, al consolidado y a la ficha del paciente por los registros del núcleo (`MenuModulos`, `Reportes`, `AccionesPaciente`). La historia clínica muestra sus enlaces («Odontograma», «Carnet de vacunas», «Referir») solo si están activos. Para quitar uno basta sacarlo de `SALUD_MODULOS`; sus tablas quedan sin uso.
- **Núcleo:** `App\Support\PersonalDeSalud` (personal activo del centro con rol médico o enfermería, usado por los Gates de los cuatro módulos clínicos), el cast `App\Casts\CifradoRed` (cifra con una clave derivada de `SALUD_RED_CLAVE`, la misma en toda la red, para los textos clínicos que viajan entre centros) y el **directorio de la red**: todos los centros bajan a todos los centros (antes, cada centro bajaba solo el suyo).
- **Odontología** (`modulos/Odontologia`, no se sincroniza): atención con motivo y observaciones cifrados, **odontograma** FDI (32 permanentes y 20 temporales, cinco caras) dibujado en SVG con Alpine (caries, obturado, sellante por cara; ausente, extracción indicada, corona, endodoncia y fractura por pieza), procedimientos (examen, profilaxis, flúor, sellante, obturación, exodoncia, destartraje, endodoncia, urgencia) e **índices CPO-D y ceo-d** calculados al guardar. Cada atención empieza con el odontograma anterior; solo la corrige su autor el mismo día. Registra quien tiene profesión odontología; médicos y enfermería lo ven. Reporte «Odontología» (atenciones nuevas y repetidas por edad, procedimientos, CPO-D desde los 6 años y ceo-d en menores de 12, con la primera atención del año de cada paciente), consolidable.
- **Vacunas** (`modulos/Vacunas`): esquema en `vac_esquema` (`salud:pai`; el que viene en `esquema-pai.csv` es **de referencia y hay que revisarlo con el PAI del SEDES**), dosis aplicadas con lote o registradas de otro lado («externa»), **carnet** con el estado de cada dosis (aplicada, toca, atrasada después de `SALUD_VACUNAS_DIAS_GRACIA` días, pendiente, fuera de edad, a demanda) y lista de **niños con dosis atrasadas** del centro. El **carnet se comparte**: las dosis bajan a los centros del mismo municipio, así el niño vacunado en otro centro llega con su carnet al día. Reporte de dosis aplicadas por vacuna y grupo de edad (sin las externas), consolidable.
- **Referencias** (`modulos/Referencias`): hoja de referencia (destino de la red o externo, servicio, prioridad, motivo, resumen, diagnóstico CIE-10, tratamiento, signos y consentimiento) que **viaja por el central solo al centro de destino**; el destino registra la llegada y escribe la **contrarreferencia**, que vuelve al origen. Si el destino está fuera de la red, se imprime la hoja y el origen registra la respuesta en papel. Se anula solo antes de la llegada. Solo la ven el centro de origen y el de destino (ni un tercero ni el administrador). Reporte de enviadas (por prioridad y destino, recibidas, respondidas) y recibidas, consolidable.
- Datos de demostración: odontólogo `dr.choque` con cuatro atenciones, carnet de dos niños (uno al día y otro atrasado) y el hospital HM-002 con referencias enviadas, recibidas y una externa respondida en papel.
- Manuales de [odontología](manuales/ODONTOLOGIA.md), [vacunas](manuales/VACUNAS.md) y [referencias](manuales/REFERENCIAS.md); guía de instalación, modelo de datos, README y CLAUDE.md actualizados.

Decisiones:

- **Tres módulos y no una historia más grande:** un centro sin odontólogo no carga el odontograma, y uno que no refiere por el sistema no necesita la clave de la red.
- **Lo que viaja es lo mínimo:** de la historia clínica no sale nada; viajan la hoja de referencia y su contrarreferencia (cifradas con la clave de la red, con el nombre del profesional como texto y sin su `personal_id`) y las dosis de vacuna del municipio.
- **Cada centro es dueño de lo que escribe:** la referencia es del origen y la contrarreferencia de quien la escribe, así la sincronización sigue aceptando de un centro solo filas con su `centro_id`.
- **El esquema del PAI no se inventa:** el archivo que viene es una referencia a revisar; el oficial se carga con `salud:pai`.

Pendiente:

- [ ] Revisar con el PAI del SEDES el esquema y con odontología del piloto los procedimientos y el reporte.
- [ ] Suplementos del menor de 5 años (hierro, vitamina A, chispitas) y cadena de frío (existencias de vacunas).
- [ ] Aviso al centro de destino cuando llega una referencia de emergencia (hoy la ve al sincronizar).

---

## Etapa 14 — Avisos por SMS o WhatsApp ✅

**Objetivo:** que el paciente reciba en su celular la confirmación y el recordatorio de su ficha, el aviso de que su turno se acerca y el de vacunas pendientes de sus hijos, **sin atar el sistema a un proveedor** ni hacer que la atención dependa de internet.

**Resultado (2026-12-10):** 241 pruebas pasando (`AvisosTest`, `AvisosCitasTest`, el recordatorio en `VacunasTest`, la pantalla en `PantallasTest` y las del portal actualizadas).

Hecho:

- **Cola de avisos** en el núcleo (`notificaciones`, `App\Notificaciones\Notificador`): los módulos ponen el aviso con `avisar()` y la tarea `salud:avisos` (cada minuto, solo si hay canales activos) lo envía. Sin conexión o con un canal caído, el aviso **espera y se reintenta** (1, 5, 15, 60 y 180 minutos) y después queda como «no enviado»; la atención nunca se detiene. Una clave por aviso evita duplicados; los avisos tienen vencimiento (un recordatorio no sale después de la cita) y se cancelan si la cita se cancela.
- **Horario de avisos** (`SALUD_AVISOS_DESDE` / `HASTA`, 08:00 a 20:00): fuera de él, esperan a la mañana.
- **Consentimiento:** `pacientes.acepta_avisos` (falso por defecto). Se pregunta en ventanilla (ficha del paciente) y en el registro del portal. Sin consentimiento o sin celular válido no se encola nada.
- **Privacidad:** el celular y el texto se guardan **cifrados** mientras esperan y **se borran al enviar** (o al vencer, cancelarse o darse por perdido); queda solo el tipo de aviso, el estado, el canal y la hora. Los textos no llevan nombre, CI ni datos clínicos. Los logs y la pantalla registran solo el canal y el tipo de error (`http-401`, `ConnectionException`).
- **Canales intercambiables** (`SALUD_NOTIFICACIONES`, en orden de preferencia; si el primero falla, prueba el siguiente):
  - `sms`: por HTTP. Formato `android` para la aplicación libre **SMS Gateway for Android** (Apache-2.0) en un celular con chip local, que el servidor alcanza **por la red interna, sin internet**; o formato `json` para un proveedor o adaptador propio. El texto va sin tildes para no partir el SMS.
  - `whatsapp`: API oficial de WhatsApp Business (Cloud API), con una plantilla de utilidad de un solo parámetro.
  - `simulado`: no envía nada; para capacitación.
  - Otro proveedor: una clase que implemente `CanalNotificacion`.
- **Avisos de Citas** (`Services/AvisosCitas`): confirmación de la ficha en línea (central); **recordatorio del día anterior** (`salud:recordar-citas`, cada hora, idempotente), que envía solo la instalación que creó la cita para que nunca salga dos veces; y **«faltan 3 turnos»** al llamar un turno (`SALUD_CITAS_AVISO_TURNOS`, 0 = no).
- **Aviso de Vacunas** (`Services/RecordatorioVacunas`, `salud:recordar-vacunas` los lunes): a la familia del menor con dosis atrasadas o que ya le tocan, uno por mes como mucho, solo desde el centro donde está registrado. No dice qué vacunas ni el nombre del niño.
- **Pantalla «Avisos»** (administrador del centro, o el central): canales y lo que les falta, cifras de los últimos 30 días por tipo y estado, y los últimos avisos, sin números ni textos. `salud:avisos --prueba=7XXXXXXX` manda un aviso de prueba; `salud:verificar` revisa los canales y la cola.
- Guía de instalación (cómo instalar la pasarela Android y la plantilla de WhatsApp), manuales del administrador y de ventanilla, modelo de datos, README y CLAUDE.md actualizados.

Decisiones:

- **Sin proveedor elegido:** el sistema queda listo para cualquiera. Para el piloto se recomienda empezar con un **celular Android con chip** (funciona sin internet, sin contrato empresarial, costo del plan) y sumar WhatsApp donde el municipio tenga cuenta empresarial.
- **Una cola y no envío directo:** la reserva y la cola del consultorio no esperan al canal, y un corte de internet no pierde avisos.
- **Consentimiento explícito** (falso por defecto) y **borrado del número al enviar**: el sistema no acumula teléfonos ni textos en otra tabla.
- **No se sincroniza:** cada instalación envía los suyos; las reglas de quién envía (el dueño de la cita, el centro de registro del niño) evitan avisos repetidos.

Pendiente:

- [ ] Elegir el canal del piloto y probarlo en campo (cobertura, costo por mensaje, entrega).
- [ ] Respuestas del paciente (p. ej. «NO» para dejar de recibir avisos o «CANCELAR» la ficha): necesita un canal con mensajes entrantes.
- [ ] Textos en quechua, aymara y guaraní según el idioma del paciente.

---

## Etapa 15 — Historia Clínica v4: materno-infantil ✅

**Objetivo:** completar el seguimiento de la madre y el niño que empezó en la Etapa 12: carnet perinatal, parto, recién nacido, puerperio, suplementos y el próximo control, con la lista de quién no volvió y un aviso el día antes.

**Resultado (2026-12-10):** 258 pruebas en verde (1921 aserciones), 9 de ellas nuevas en `MaternoInfantilTest`.

Hecho:

- **Carnet perinatal (CLAP):** peso previo, talla de la madre (IMC previo) y embarazo planeado en la captación; **exámenes de la embarazada** (`hcl_examenes_prenatales`: grupo y factor, hemoglobina, VIH, sífilis, glucemia, orina, hepatitis B, otro) con el resultado **cifrado** y la marca «alterado». Las vacunas de la embarazada (dT, influenza) siguen en el módulo Vacunas.
- **Parto** (`Services/Partos`, `hcl_partos` y `hcl_recien_nacidos`): fecha y hora, edad gestacional, vía, lugar (este centro, otro establecimiento, domicilio, en el camino), quién lo atendió y complicaciones; uno o más recién nacidos con sexo, vivo o muerto, peso, talla, perímetro cefálico y Apgar. Registrar el parto **cierra el embarazo** (parto o cesárea).
- **Recién nacido como paciente:** cada nacido vivo se registra solo, con código temporal `SD-…`, el nombre «Recién nacido», los apellidos de la madre y su celular, domicilio, idioma y consentimiento de avisos; con peso y talla queda además su **primer control de crecimiento** (puntaje Z al nacer). La ventanilla completa el nombre después.
- **Puerperio** (`hcl_controles_puerperio`): controles en los 42 días después del parto (`historia.puerperio_dias`), con días posparto, presión, temperatura, involución uterina, loquios, lactancia materna exclusiva, método anticonceptivo elegido, sulfato ferroso y próximo control.
- **Suplementos del menor de 5 años** (`Services/Suplementos`): esquema en `hcl_suplementos_esquema`, importado con `salud:suplementos` (el CSV que viene, con vitamina A, chispitas y hierro, es **de referencia** y `salud:verificar` lo recuerda); estado de cada dosis (entregada, le toca, próxima, ya pasó la edad) y registro de entregas, una por dosis.
- **Próximo control** en los controles prenatales, de crecimiento y de puerperio. En los dos primeros se **sugiere** según la edad (`historia.proximo_control`, a revisar con la norma) y el personal lo cambia.
- **Seguimiento materno-infantil** (`/historia/seguimiento`, `Services/Seguimiento`): controles vencidos, puérperas sin control y suplementos que tocan, con el celular para buscar a la familia.
- **Aviso el día antes** del próximo control (`Services/RecordatorioControles`, `salud:recordar-controles` a las 09:00, solo en el centro y a quien aceptó avisos): el texto dice «un control de salud», sin revelar un embarazo ni el nombre.
- **Reporte «Programas materno-infantiles»** (antes «Control prenatal y crecimiento»): suma exámenes realizados y alterados, partos por vía, lugar y quién atendió, nacidos vivos y muertos, bajo peso al nacer, Apgar bajo, controles de puerperio (primeros, en la primera semana, lactancia exclusiva, método elegido) y entregas de suplementos; CSV y consolidado municipal.
- Datos de demostración (exámenes de Lucía, parto de Noemí con su recién nacida y control de puerperio, suplementos de Mateo y Valentina), pruebas (`MaternoInfantilTest`, `PantallasTest`), manuales de enfermería, historia clínica, ventanilla y administrador, guía de instalación, modelo de datos y CLAUDE.md actualizados.

Decisiones:

- **Todo dentro de Historia Clínica:** el parto y el puerperio son parte del mismo embarazo; los suplementos, del crecimiento del niño.
- **Esquema de suplementos y plazos de control de referencia**, como el esquema del PAI: el sistema no inventa la norma; se revisa con el SEDES y se reemplaza sin tocar el código.
- **El recién nacido usa los datos de contacto de la madre** (incluido su consentimiento de avisos), porque el celular es el de la familia.
- **Aviso sin datos clínicos:** «un control de salud», para no revelar un embarazo a quien vea el celular.

Pendiente:

- [ ] Revisar con enfermería del piloto el formulario CLAP que usan y los indicadores del SNIS (y ajustar exámenes, plazos y reporte).
- [ ] Revisar el esquema de suplementos con el programa de nutrición del SEDES.
- [ ] Partograma y atención del parto en el centro (hoy se registra el resultado, no el trabajo de parto).

---

## Etapa 18 — Atención de enfermería ✅

**Objetivo:** que lo que enfermería hace sin médico (curaciones, inyectables, nebulizaciones…) quede registrado y cuente en los reportes, y que enfermería tenga en Citas la cola del día para tomar la preconsulta. Se adelantó a las etapas 15 a 17 porque enfermería entraba a Citas y no tenía ninguna pantalla.

**Resultado (2026-12-10):** 249 pruebas pasando (`AtencionEnfermeriaTest`, la cola en `TurnosTest` y `PantallasTest`).

Hecho:

- **Atención de enfermería** en la historia clínica (`hcl_atenciones_enfermeria`, `Services/AtencionesEnfermeria`): motivo, signos vitales, **procedimientos** de un catálogo (`Enums/ProcedimientoEnfermeria`: curación, inyectable, nebulización, control de presión, retiro de puntos, toma de muestra, educación en salud, otro; al menos uno), observaciones y medicamentos aplicados. Motivo, observaciones y dosis van **cifrados**. La registran enfermería y médicos del centro (Gate `historia.acceder`) y la ven todos ellos en la historia del paciente; ventanilla, administrador y otros centros, no.
- **Registro aparte de la consulta médica:** su autor la **corrige el mismo día**; desde el día siguiente queda cerrada y solo admite **aclaraciones** (`hcl_enfermeria_aclaraciones`), como la consulta.
- **Receta interna:** si los medicamentos salen de la farmacia del centro (casilla marcada por defecto), se emite `RecetaEmitida` **una sola vez**, al registrar; Farmacia la recibe como una receta por entregar y la descuenta al entregar. Por eso los medicamentos no se corrigen: se aclaran.
- **Cola para enfermería** en Citas (`/citas/enfermeria`, rol `enfermeria`, `TurnoPolicy::enfermeria`): los pacientes en espera o llamados de cada consultorio, en orden de atención, con nombre y edad (es una pantalla del personal, no la del pasillo). Historia Clínica pone el enlace «Tomar preconsulta» (o «Preconsulta tomada ✓») por `AccionesPaciente`, y la preconsulta **vuelve a la cola** al guardar (solo a direcciones de la misma aplicación). Con eso enfermería vuelve a ver el módulo Citas en su menú.
- **Reporte «Atención de enfermería»** (`Services/ReporteEnfermeria`, Reportes → Enfermería): atenciones nuevas y repetidas por grupo de edad y sexo, procedimientos y atenciones con medicamentos de farmacia; descarga CSV y **consolidado municipal** (`historia.enfermeria`, mensual).
- Datos de demostración (dos atenciones de enf. Ticona), pruebas (`AtencionEnfermeriaTest`, la cola en `TurnosTest`, `PantallasTest`), manuales de enfermería, historia clínica, farmacia y administrador, modelo de datos y CLAUDE.md actualizados.

Decisiones:

- **Dentro de Historia Clínica**, no un módulo aparte: es parte del expediente del paciente y usa sus signos, su acceso y su reporte.
- **Catálogo fijo en un enum**, como los procedimientos de odontología: se ajusta en un solo lugar cuando el piloto lo revise; los valores guardados no se renombran.
- **Sin botón «cerrar»:** la atención se cierra sola al terminar el día, para no dejar borradores olvidados.

Pendiente:

- [ ] Revisar con enfermería del piloto el catálogo de procedimientos y cómo los informa al SNIS.
- [ ] Sugerir el medicamento del catálogo de Farmacia al escribirlo (hoy es texto libre; Farmacia lo sugiere al recibir la receta).

---

## Módulos y próximos pasos posibles

Cada módulo vive en `modulos/`, se activa por centro (`SALUD_MODULOS`) y se puede vender por separado (implementación, capacitación y soporte). Los tres se comunican solo por eventos del núcleo:

```
Citas ──CitaAtendida──► HistoriaClinica ──RecetaEmitida──► Farmacia
(cola, QR,              (consulta, CIE-10,                 (entrega por lote,
 reserva en línea)       receta)                            kárdex, alertas)
```

| Módulo | Estado | Etapas |
|---|---|---|
| Citas (`cit_`) | ✅ Completo; piloto en campo pendiente | 1–7 |
| Historia Clínica (`hcl_`) | ✅ Cuarta versión (enfermería, materno-infantil completo, atención de enfermería) | 8, 12, 15, 18 |
| Farmacia (`far_`) | ✅ Primera versión | 9 |
| Reportes SNIS (en cada módulo) | ✅ Primera versión | 10 |
| Consolidado municipal (central) | ✅ Primera versión | 11 |
| Odontología (`odo_`) | ✅ Primera versión (opcional) | 13 |
| Vacunas (`vac_`) | ✅ Primera versión (opcional; carnet compartido en el municipio) | 13 |
| Referencias (`ref_`) | ✅ Primera versión (opcional; necesita `SALUD_RED_CLAVE`) | 13 |
| Avisos por SMS o WhatsApp (núcleo) | ✅ Primera versión (canal por elegir) | 14 |

## Etapas que quedan

Propuestas a partir de lo pendiente de las etapas anteriores. El orden se puede cambiar; antes de empezar cada una se confirma su alcance. El piloto en campo (Etapa 7) sigue abierto en paralelo.

### Etapa 16 — Reserva por promotor de salud ⬜

**Objetivo:** que en las comunidades sin internet ni celular inteligente alguien pueda sacar la ficha por el paciente.

- **Rol `promotor`**, ligado a un centro y a sus comunidades: busca o registra pacientes de su zona y les saca fichas en línea desde su celular, con un cupo diario limitado y sin acceso a datos clínicos.
- La ficha queda a nombre del paciente (con su comprobante y código corto, que el promotor dicta o anota); la auditoría registra qué promotor la sacó.
- Lista de sus reservas del día y de los pacientes que no se presentaron.
- **Respuestas por SMS** (pendiente de la Etapa 14): «NO» para dejar de recibir avisos y «CANCELAR» para liberar la ficha, con un canal que reciba mensajes.
- Indicador de fichas sacadas por promotor (solo cifras).

### Etapa 17 — Idiomas originarios ⬜

**Objetivo:** atender en el idioma del paciente (ya se guarda su idioma preferido desde la Etapa 1).

- Interfaz del **portal del paciente**, el **ticket**, la **pantalla de turnos** (texto y voz, si el equipo tiene la voz) y los **avisos por SMS o WhatsApp** en quechua, aymara y guaraní, según el idioma del paciente.
- Archivos de traducción en `lang/qu`, `lang/ay` y `lang/gn`, que pueda revisar y corregir un traductor sin tocar el código.
- Las pantallas del personal siguen en castellano.
- Antes de empezar: conseguir traductores que validen los textos con hablantes de cada zona.

### Otros pendientes sueltos

- Aviso al centro de destino cuando llega una referencia de emergencia (Etapa 13).
- Cadena de frío y existencias de vacunas (Etapa 13).
- Revisar con el PAI del SEDES el esquema de vacunación y con odontología del piloto sus procedimientos (Etapa 13).
- Elegir y probar en campo el canal de avisos del piloto (Etapa 14).

## Decisiones tomadas

| Decisión | Resultado |
|---|---|
| Framework | Laravel sobre XAMPP (Apache + PHP + MariaDB) |
| Licencia | AGPL-3.0 |
| Arquitectura | Núcleo + módulos en `modulos/`, activables por centro |
| Datos en el QR | El CI no va en el QR: solo entra en la firma |
| Base de datos | Se crea por migraciones etapa por etapa; mapa completo desde la Etapa 0 |
| Comunicación entre módulos | Solo por eventos y registros del núcleo (`CitaAtendida`, `RecetaEmitida`, `AccionesPaciente`, `MenuModulos`); ningún módulo lee tablas de otro |
| Historia clínica | Queda en el centro, cifrada con `APP_KEY`; no se sincroniza con el central (Etapa 8) |
| Farmacia | Sin precios ni cobros (SUS); entrega FEFO; kárdex de solo inserción (Etapa 9) |
| Reportes | Solo cifras; cada módulo calcula los suyos y el núcleo los lista (Etapa 10) |
| Consolidado | El centro calcula sus cifras y el central las suma; nunca viajan registros clínicos (Etapa 11) |
| Módulos clínicos opcionales | Odontología, Vacunas y Referencias son módulos aparte que se quitan de `SALUD_MODULOS` sin tocar los demás (Etapa 13) |
| Datos entre centros | Solo la hoja de referencia con su contrarreferencia (cifradas con la clave de la red) y el carnet de vacunas del municipio (Etapa 13) |
| Avisos al paciente | Cola en el núcleo con consentimiento, horario y reintentos; canales intercambiables (SMS por celular Android, WhatsApp, otros); el número se borra al enviar (Etapa 14) |
| Roles | Un rol nuevo (p. ej. `farmacia`) se agrega al enum del núcleo y lo crea una migración en las instalaciones en uso |

## Decisiones pendientes

- **Hosting del servidor central:** nube nacional, servidor del municipio o un proveedor elegido por el cliente.
- **Canal de avisos del piloto:** celular Android con chip (recomendado para empezar), un proveedor de SMS o WhatsApp Business (costos y cuenta empresarial). El sistema ya soporta los tres (Etapa 14).
