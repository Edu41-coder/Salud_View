# CLAUDE.md — Salud View

Sistema **modular** de gestión para centros de salud públicos de Bolivia (1er y 2do nivel), pensado para venderse a **municipios** (cliente piloto) y luego a SEDES y cajas de salud. Primer módulo: **Citas**, con colas mixtas (en línea + presencial) y validación por QR firmado que funciona sin internet. Segundo: **Historia Clínica** (Etapa 8). Tercero: **Farmacia** (Etapa 9). Después, **reportes para el SNIS** (Etapa 10), el **consolidado municipal** en el central (Etapa 11) la **Historia Clínica v2** con enfermería (Etapa 12) en la Etapa 13, tres módulos clínicos opcionales (**Odontología**, **Vacunas** y **Referencias**) y, en la Etapa 14, los **avisos por SMS o WhatsApp**.

- Plan por etapas y estado actual: [docs/ETAPAS.md](docs/ETAPAS.md). Antes de empezar una tarea, revisa en qué etapa estamos y no adelantes trabajo de etapas futuras sin pedirlo.
- Mapa de la base de datos: [docs/MODELO_DATOS.md](docs/MODELO_DATOS.md) (se crea en la Etapa 0). Mantenlo al día cuando cambie una migración.

## Principios no negociables

1. **El centro de salud nunca depende de internet para atender.** Admisión, cola, pantalla de turnos, tickets y validación de QR funcionan solo con la red local. Internet solo agrega canales (reserva en línea, SMS, sincronización).
2. **Software libre (AGPL-3.0).** Todo el código lleva esta licencia. Solo se usan dependencias con licencia compatible (MIT, BSD, Apache-2.0, LGPL, GPL/AGPL). No se usan servicios cerrados obligatorios. El negocio está en la implementación, el soporte y el hosting de cada módulo, no en licencias.
3. **Sin recursos externos en tiempo de ejecución.** Nada de CDN, Google Fonts ni scripts remotos: todo se compila y se sirve localmente (Vite). Node.js solo se usa en desarrollo para compilar.
4. **Hardware modesto.** Tiene que correr en una PC o mini-PC básica con XAMPP o similar. Evita dependencias pesadas (Redis, Node en producción, Docker obligatorio).
5. **Privacidad desde el diseño.** Los datos de salud son sensibles: cifrado de campos sensibles, control de acceso por rol, bitácora de auditoría y ningún dato personal en logs, URLs ni códigos QR.

## Stack

- **Backend:** Laravel 13 sobre PHP 8.3+ (en desarrollo: PHP 8.5 de XAMPP).
- **Base de datos:** MariaDB 10.11 (XAMPP), con el driver `mariadb` de Laravel. Escribe SQL portable; no uses funciones exclusivas de MariaDB sin justificarlo.
- **Servidor web:** Apache de XAMPP, con un VirtualHost que apunta a `public/`, o `php artisan serve` en desarrollo.
- **Frontend:** Blade + Alpine.js + Tailwind CSS, compilados con Vite. Las pantallas de cola se actualizan por *polling* (cada 2–3 s), sin WebSockets.
- **Colas de trabajos:** driver `database` (no Redis).
- **API de sincronización:** REST JSON, autenticación con Laravel Sanctum (un token por centro).
- **QR:** generado con `chillerlan/php-qrcode` (MIT) en formato SVG (no requiere GD) y leído con un lector USB (que funciona como teclado) o con `html5-qrcode` (Apache-2.0) servido localmente.
- **Pruebas:** PHPUnit, contra la base `salud_view_test` en MariaDB (no SQLite), para probar el mismo motor que en producción. Helpers de `Tests\TestCase`:
  - `usuarioCon(Rol::AdminCentro, $centro = null)` crea una cuenta con su rol (y su centro); requiere `RefreshDatabase`.
  - `conEntorno([...])` reinicia la aplicación con otras variables (p. ej. `SALUD_MODO=central`). No lo combines con datos de `RefreshDatabase`: la aplicación nueva usa otra conexión.
  - `tests/Feature/PantallasTest` abre todas las pantallas con los datos de demostración: agrega ahí cada pantalla nueva.

## Arquitectura modular

```
Salud_View/
├── app/                    ← NÚCLEO compartido: pacientes, centros, personal,
│                              usuarios, roles, sincronización, auditoría
├── modulos/
│   ├── Citas/              ← primer módulo (etapas 1–7)
│   ├── HistoriaClinica/    ← segundo módulo (etapa 8)
│   ├── Farmacia/           ← tercer módulo (etapa 9)
│   └── Odontologia/  Vacunas/  Referencias/   ← opcionales (etapa 13)
└── docs/
```

- **El núcleo** (`app/`) contiene lo que comparten todos los módulos. Un paciente se registra **una sola vez**.
- **Cada módulo** vive en `modulos/<Nombre>/` con espacio de nombres `Modulos\<Nombre>\` (PSR-4 en `composer.json`) y su propio `ServiceProvider`, que registra migraciones, rutas, vistas, permisos y jobs.

```
modulos/Citas/
├── CitasServiceProvider.php
├── Http/Controllers/   Http/Requests/
├── Models/   Services/   Policies/   Jobs/   Console/
├── database/migrations/   database/seeders/
├── resources/views/       (vistas con el prefijo citas::)
├── routes/web.php   routes/api.php
└── Tests/Feature/   Tests/Unit/   (con mayúscula, por PSR-4: Modulos\Citas\Tests)
```

- **Activación por centro** en `.env`: `SALUD_MODULOS=citas,historia`. `App\Providers\ModulosServiceProvider` registra solo los ServiceProviders de los módulos activos, según el catálogo de `config/salud.php` (para agregar un módulo, regístralo ahí). Un nombre desconocido detiene el arranque con un mensaje claro.
- **Menú:** cada módulo agrega su entrada desde su ServiceProvider con `App\Support\MenuModulos::registrar()` (el último argumento, opcional, es la habilidad del Gate para verla). El núcleo nunca nombra módulos en sus vistas.
- **Enlaces sobre un paciente:** un módulo ofrece enlaces en pantallas de otros (p. ej. «Historia clínica» en el consultorio de Citas y en la ficha del paciente) registrándolos en `App\Support\AccionesPaciente`; la pantalla los muestra con `->para($paciente, $usuario)` sin conocer al módulo.
- **Lectura de la configuración:** siempre a través de `App\Support\Salud` (`modo()`, `esCentral()`, `esLocal()`, `centro()`, `modulos()`), que valida los valores.
- **Reglas de dependencia:** un módulo puede usar el núcleo, pero el núcleo no conoce los módulos. Entre módulos se comunican por **eventos** (p. ej. `Citas` emite `CitaAtendida` y `HistoriaClinica` lo escucha), sin llamadas directas, para que cada módulo funcione aunque los otros estén desactivados.
- Las tablas de cada módulo llevan un prefijo: `cit_`, `hcl_`, `far_`, `odo_`, `vac_`, `ref_`. Las del núcleo no llevan prefijo.

```
Citas ──CitaAtendida──► HistoriaClinica ──RecetaEmitida──► Farmacia
                        (consulta, CIE-10)                 (dispensación,
                                                            descuenta stock)
```

## Un solo código, dos modos

```
                ┌───────────────────────────┐
  Paciente ───► │   SERVIDOR CENTRAL (nube) │ ◄── Web / WhatsApp / SMS
  (celular)     │   SALUD_MODO=central      │
                └─────────────┬─────────────┘
                              │ sincroniza cuando hay internet
                              ▼
                ┌───────────────────────────┐
                │ SERVIDOR LOCAL del centro │  PC con XAMPP en la red interna
                │ SALUD_MODO=local          │  funciona SIEMPRE, sin internet
                └──┬──────────┬──────────┬──┘
                   ▼          ▼          ▼
              Ventanilla   Consultorio  Pantalla de turnos
              (admisión)   (médico)     + ticket impreso
```

```
SALUD_MODO=central   # servidor en la nube: reservas en línea, consolidación, administración
SALUD_MODO=local     # servidor en el centro de salud: ventanilla, cola, pantalla, validación de QR
SALUD_CENTRO=CS-045  # solo en modo local: código del centro
```

- Rutas: `routes/web.php` (comunes), `routes/local.php` y `routes/central.php` (se carga solo la del modo activo, desde `bootstrap/app.php`). Los menús y jobs que dependen del modo usan `Salud::esCentral()` / `Salud::esLocal()`. No dupliques código entre modos.

### Cupos repartidos por canal (evita la doble reserva)

| Médico X, lunes | Cupos | Quién los controla |
|---|---|---|
| En línea (web/WhatsApp) | 8 | Servidor central |
| Presencial (ventanilla) | 10 | Servidor local |
| Emergencias / prioridad | 2 | Servidor local |

- El central solo asigna cupos `online`; el local solo `presencial` y `prioridad`. Así no puede haber doble reserva aunque no haya conexión.
- **Liberación:** a la hora de corte (`SALUD_CITAS_HORA_CORTE`, 07:00), los cupos `online` del día no reservados pasan a `presencial` (`LiberadorCupos`). La regla depende solo del reloj: el central deja de ofrecerlos a la misma hora, sin necesidad de conexión.
- **Generación:** `GeneradorCupos` crea los cupos de los próximos `SALUD_CITAS_DIAS_AGENDA` días (14). Los ids de los cupos son **UUID v5 deterministas** (`Cupo::idPara(horario, fecha, hora)`), la única excepción a UUID v7: el central y los centros generan los mismos cupos sin conexión, y regenerar nunca duplica. Feriados y ausencias los aplica `AplicadorBloqueos`, que es idempotente y nunca toca cupos `reservado`.
- **Tareas programadas** (en el ServiceProvider del módulo): `salud:generar-cupos` a las 00:30 y `salud:liberar-cupos` cada 5 minutos. Necesitan `php artisan schedule:work` o el Programador de tareas de Windows.

### Ventanilla y cola (Etapa 3)

- **Flujo:** ventanilla (`EmisorTurnos`) → turno `A-001` en la cola del profesional del cupo → consultorio (`AtencionTurnos`: llamar, volver a llamar, atender, finalizar, ausente) → pantalla del pasillo (polling a `/citas/pantalla/estado`). *Finalizar* emite `App\Events\CitaAtendida`.
- Las reglas de la cola viven en esos servicios; si una operación no está permitida lanzan `OperacionNoPermitida`, que vuelve a la pantalla con el mensaje en el error `turno`.
- **La pantalla y el ticket nunca muestran nombres ni documentos**, solo número, servicio y consultorio. La voz de la pantalla usa solo voces instaladas en el equipo.

### Sincronización (Etapa 5)

- **Núcleo genérico en `app/Sync`:** `RegistroSync` (qué tablas viajan), `BandejaSync` (anota en `sync_outbox` solo entidad, id y versión, nunca datos), `ReceptorSync` (aplica filas recibidas), `EmisorBajada` (bajada en el central, cursor con 120 s de solape), `ClienteSync` (HTTP) y `Sincronizador` (orquesta en el local: sube, luego baja). Cada módulo declara sus tablas con `EntidadSync` en su ServiceProvider (`sube`, `baja`, `orden`, `excluir`, `incluir`, `adjuntos`, `alAplicar`); ver `modulos/Citas/Sync/EntidadesCitas.php`.
- Las tablas que se sincronizan usan **UUID v7** (`HasUuids`) y las columnas `origen` y `sincronizado_en` (migración: `$table->sincronizable()`; modelo: trait `App\Models\Concerns\Sincronizable`, que llena `origen` con `Salud::identidad()` y anota cada cambio en la bandeja). `sincronizado_en` = `updated_at` de la última versión acordada; si `updated_at` es posterior, hay cambios pendientes.
- **Ids deterministas** para que dos instancias sin conexión creen el mismo registro: `IdDeterminista` (UUID v5 de la clave natural) en centros, servicios y feriados; `Paciente::idPara` (HMAC con `SALUD_RED_CLAVE`, igual en toda la red) para pacientes con CI. MariaDB 10.11 rechaza algunos UUID v8: por eso el nibble de versión es 5.
- **Conflictos:** si solo un lado cambió, se aplica lo más nuevo; si cambiaron los dos, gana el dueño (`origen`) y el perdedor adopta los datos ganadores. `sync_conflictos` guarda solo nombres de campos. Los errores se guardan como código (`sql-1062`), nunca con el mensaje de la base.
- **API v1** (`routes/api.php`, `/api/v1/sync/subir|bajar`): solo en el central (middleware `SoloCentral`, que corre antes que `auth` y responde 404 en el local). Un token Sanctum por centro (`Centro` es `Authenticatable`); un centro solo escribe filas de su `centro_id`. La API no pasa por `TrimStrings` ni `ConvertEmptyStringsToNull`.
- **Configuración del local:** `SALUD_SYNC_URL` (https), `SALUD_SYNC_TOKEN` (de `php artisan salud:sync-token CS-001` en el central) y `SALUD_RED_CLAVE`. Tareas: `salud:sync` cada 2 minutos y `salud:sync --completo` a las 22:30, solo si están configurados.
- **Directorio de la red:** los `centros` bajan a todos los centros (destinos de referencias, carnet de vacunas compartido).
- Los cupos no viajan como tabla: se generan igual en ambos lados y el cupo acompaña a su cita como adjunto.
- **Pruebas:** `tests/Feature/Sync/DosInstanciasTest` usa una segunda base `salud_view_test_central` (se crea sola), cambia de instancia con `enCentral()`, dirige `Http::fake` al kernel real y simula cortes con `Http::failedConnection()`.

### Piloto y mantenimiento (Etapa 7)

- **Respaldos:** `App\Respaldo\Respaldador` (mysqldump → gzip → `CifradoRespaldo`, AES-256-GCM por bloques autenticados) en `SALUD_RESPALDO_CARPETA`, cada noche; los archivos intermedios sin cifrar se borran siempre. La contraseña de la base va por `MYSQL_PWD`, nunca en la línea de comandos. `salud:restaurar` restaura o solo descifra.
- **Revisión de la instalación:** `App\Support\Diagnostico` (`salud:verificar`). Los módulos agregan sus revisiones con `registrar()`; el programador de tareas deja un latido cada minuto para saber si corre.
- **Logs:** los `QueryException` se registran solo con el código y la consulta con `?` (`bootstrap/app.php`), porque traen los valores y MariaDB repite el valor duplicado. No registres excepciones con datos de personas.
- **Indicadores** (`MetricasCitas`, Citas → Indicadores, CSV con `;` y BOM para Excel): solo cifras. Espera = de la emisión del turno al primer llamado. Encuesta anónima en `cit_encuestas` (rol pantalla, tablet de la sala).
- Documentación de campo: [docs/INSTALACION.md](docs/INSTALACION.md), [docs/manuales/](docs/manuales/) y [docs/piloto/](docs/piloto/). Si cambias una pantalla, revisa que su manual siga diciendo lo mismo.

### Historia Clínica (Etapa 8)

- Módulo `modulos/HistoriaClinica` (`historia` en `SALUD_MODULOS`, rutas `/historia`, vistas `historia::`, tablas `hcl_`). Lógica en `Services/RegistroConsultas` (abrir, guardar, cerrar, aclarar, descartar) y acceso en `ConsultaPolicy` (Gate `historia.acceder`).
- **Solo profesionales del centro:** rol `medico` con su ficha de `Personal` activa en ese centro. Las cerradas las ven todos ellos; los borradores, solo su autor. Admisión, pantalla y administradores no la leen.
- **Consulta cerrada = inmutable** (el modelo lanza `LogicException` si cambia algo que no sea `cita_id`/`servicio_id`); las correcciones son aclaraciones del autor. Los borradores descartados quedan con soft delete.
- **Textos clínicos cifrados** con el cast `encrypted` (`APP_KEY`). Ningún registro de la historia se sincroniza con el central; solo las cifras de sus reportes (Etapa 11). Cada lectura se audita a mano (`ver-historia`, `ver`, `imprimir-receta`).
- Escucha `CitaAtendida` (`Listeners/RegistrarAtencion`): vincula la consulta escrita hoy para ese paciente con la cita o deja un borrador pendiente. Al cerrar con receta emite `App\Events\RecetaEmitida`.
- CIE-10 en `hcl_cie10`: básico en `database/seeders/cie10-basico.csv` (dato base) y `salud:cie10 archivo.csv` para el oficial.
- **Etapa 12 (enfermería):** rol `enfermeria` con su `Personal` activo en el centro (`ConsultaPolicy::personalDeSalud`, Gate `historia.acceder`); las consultas médicas son solo del rol `medico` (`ConsultaPolicy::profesional`, Gate `historia.consultas`). `Services/Preconsultas` (sus signos pasan a la consulta de ese día al abrirla o al recibir `CitaAtendida`), `Services/ControlesPrenatales` (FPP = FUM + 280, edad gestacional en días) y `Services/ControlesCrecimiento` con `PuntajeZ` (LMS de la OMS, corrección de 0,7 cm y más allá de ±3 DE). Las tablas de la OMS **no se incluyen ni se inventan**: se importan con `salud:oms`; sin ellas el puntaje queda en null.
- **Etapa 15 (materno-infantil):** exámenes de la embarazada (`hcl_examenes_prenatales`, resultado cifrado), `Services/Partos` (registrar el parto cierra el embarazo y crea a cada recién nacido vivo como paciente con código temporal y los datos de contacto de la madre, más su control de crecimiento al nacer; `registrarPuerperio` dentro de `historia.puerperio_dias`), `Services/Suplementos` (esquema en `hcl_suplementos_esquema`, importado con `salud:suplementos`; el CSV que viene es de referencia), `proximo_control` sugerido por `ProximoControl` (plazos en `historia.proximo_control`) y `Services/Seguimiento` (faltantes y controles de mañana). Todo suma al reporte `historia.programas` («Programas materno-infantiles»).
- **Etapa 18 (atención de enfermería):** `Services/AtencionesEnfermeria` (registrar, corregir el mismo día por su autor, aclarar desde el día siguiente), procedimientos en `Enums/ProcedimientoEnfermeria`, reporte consolidable `historia.enfermeria` (`Services/ReporteEnfermeria`). Los medicamentos de la farmacia del centro emiten `RecetaEmitida` una sola vez al registrar (el id de la atención hace de receta y de consulta). Citas ofrece al rol `enfermeria` la cola del día (`/citas/enfermeria`); el enlace «Tomar preconsulta» lo pone Historia Clínica con `AccionesPaciente` (contexto `['preconsulta' => url de vuelta]`).

### Farmacia (Etapa 9)

- Módulo `modulos/Farmacia` (`farmacia` en `SALUD_MODULOS`, rutas `/farmacia` con el Gate `farmacia.operar`: rol `farmacia` o `admin_centro`). Lógica en `Services/Inventario` (ingresos, ajustes, bajas, existencias, alertas), `Services/Dispensador` (entrega FEFO, por partes, cierre) y `Services/RecepcionRecetas`.
- **Todo cambio de saldo pasa por `Inventario::mover()`** y deja una línea en `far_movimientos` (inmutable) con el saldo del lote. Nunca actualices `far_lotes.cantidad` a mano. Las entregas bloquean los lotes (`lockForUpdate`) y nunca usan lotes vencidos.
- Escucha `RecetaEmitida`, que trae los medicamentos recetados: Farmacia no lee tablas `hcl_`. Sugiere el medicamento del catálogo por código LINAME o por nombre; quien entrega lo confirma.
- Catálogo básico en `database/seeders/medicamentos-basico.csv`; `salud:liname archivo.csv` para la lista completa.

### Reportes (Etapa 10)

- **Cada módulo calcula sus reportes** sobre sus propias tablas y los registra en `App\Support\Reportes` (`registrar(clave, grupo, nombre, descripcion, ruta, permiso)`); la página `/reportes` del núcleo lista los que el usuario puede ver.
- Piezas comunes: `App\Enums\GrupoEtario` (grupos de edad del SNIS, edad a la fecha de la atención), `App\Support\SemanaEpidemiologica` (domingo a sábado), `App\Support\Periodo` (desde/hasta de la consulta, mes en curso por defecto, máximo un año), `App\Support\Csv` (para Excel: `;`, coma decimal, BOM) y el componente `x-periodo`. La descarga es la misma ruta con `?formato=csv`.
- **Solo cifras:** nunca nombres, documentos ni textos clínicos. Historia Clínica (`ReportesClinicos`, Gate `historia.reportes`: médicos, enfermería y `admin_centro`) cuenta solo consultas cerradas (y en «programas», los controles prenatales y de crecimiento); los eventos de vigilancia y sus rangos CIE-10 están en `modulos/HistoriaClinica/config/historia.php`. Farmacia (`ReporteMovimiento`) saca los saldos del kárdex.

### Consolidado municipal (Etapa 11)

- Un reporte se hace **consolidable** con `Reportes::registrarConsolidado(clave, grupo, nombre, descripcion, periodicidad, generador, vista)`: el generador `(centro_id, Periodo) => array` devuelve cifras **sumables** (mapas con claves de texto y números en las hojas; nada de listas, porque se suman por clave), y la vista del módulo usa el componente `x-consolidado` con `$total`, `$porCentro`, `$faltan` y `$centros`.
- **En el centro:** `App\Support\Cifras\GeneradorCifras` (`salud:cifras`, a las 22:15) guarda en `cifras` los 2 últimos meses y las 3 últimas semanas epidemiológicas (`PeriodoCifras`). Ids UUID v5 de centro + reporte + periodo; la tabla sube con la sincronización como cualquier otra.
- **En el central:** `/consolidado` (`ConsolidadoController`, middleware `SoloCentral`, Gate `consolidado.ver`). `Consolidador::sumar()` suma recursivamente; `Ambito` decide los centros (el rol `municipio` siempre el suyo; `admin_central` elige departamento y municipio). Lo que no es sumable (CPM, meses de existencia) se recalcula después de sumar. El central necesita los módulos activos para tener sus vistas.
- **Solo números:** nunca nombres de pacientes ni de profesionales, ni textos clínicos.

### Odontología, Vacunas y Referencias (Etapa 13)

- **Tres módulos opcionales** (`odontologia`, `vacunas`, `referencias` en `SALUD_MODULOS`; rutas `/odontologia`, `/vacunas`, `/referencias`). Se quitan sacándolos de `SALUD_MODULOS`: ninguno importa clases de otro, la historia clínica muestra sus enlaces por `AccionesPaciente` (contexto `['modulo' => 'historia']`).
- **Acceso:** `App\Support\PersonalDeSalud::de($user, Rol ...)` = ficha de `Personal` activa en el centro con rol médico o enfermería (por defecto). Sus Gates `<modulo>.acceder` y `<modulo>.reportes` (este suma `admin_centro`); `odontologia.registrar` exige la profesión odontología.
- **Odontología** (no se sincroniza): `Services/Odontograma` (piezas FDI, caras `V L M D O`, `normalizar`, índices CPO-D y ceo-d), `RegistroOdontologico` (cada atención copia el odontograma anterior; la corrige su autor el mismo día) y `ReporteOdontologia`. Motivo y observaciones con `encrypted`.
- **Vacunas:** esquema en `vac_esquema` (`salud:pai`; el CSV que viene es de referencia, a revisar con el PAI), `Services/Vacunacion` (registrar, anular) y `Services/Carnet` (estado de cada dosis). `vac_dosis` sube y baja a los centros del **mismo municipio** (carnet compartido), sin `personal_id`.
- **Referencias:** `Services/Derivaciones` (enviar, recibir, responder, anular). La referencia es del origen y baja solo al destino; la contrarreferencia es de quien la escribe y baja a los dos. Destino externo: se imprime y el origen registra la respuesta en papel. Solo la ven origen y destino. Los textos usan el cast `App\Casts\CifradoRed` (clave derivada de `SALUD_RED_CLAVE`, igual en toda la red; sin ella lanza `RuntimeException` y `salud:verificar` da error); el profesional viaja como texto, nunca su `personal_id`.
- Los tres registran un reporte consolidable (`odontologia.atencion`, `vacunas.dosis`, `referencias.resumen`).

### Avisos por SMS o WhatsApp (Etapa 14)

- **Cola en el núcleo:** `App\Notificaciones\Notificador::avisar($paciente, $tipo, $clave, $texto, $vence, $centroId)` pone el aviso en `notificaciones` (modelo `Notificacion`); `salud:avisos` lo envía cada minuto con `procesar()`. Nunca envíes directo desde una pantalla o un servicio: la cola reintenta sin conexión (`Notificador::ESPERAS`), respeta el horario (`salud.avisos.horario`), el vencimiento y la cancelación (`cancelar($clave)`), y prueba los canales en el orden de `SALUD_NOTIFICACIONES` hasta que uno funcione.
- **Reglas:** solo a pacientes con `acepta_avisos` y celular válido (`Celular::internacional`, +591); la clave (`cita-recordatorio:<id>`) evita duplicados; texto de hasta 320 caracteres **sin nombres, documentos ni datos clínicos**. Celular y texto van cifrados y se borran al cerrar el aviso. Logs y pantalla: solo canal y código de error (`Notificador::codigoError`).
- **Canales** (`app/Notificaciones/Canales`, registrados en `NotificacionesServiceProvider`): `sms` (HTTP; formato `android` para SMS Gateway for Android en la red local, o `json`), `whatsapp` (Cloud API con plantilla de un parámetro) y `simulado`. Un canal nuevo implementa `CanalNotificacion` (y `CanalConfigurable` si necesita `.env`) y lanza una excepción si falla.
- **Quién envía** (los avisos no se sincronizan): la instalación dueña del registro. Citas (`Services/AvisosCitas`): confirmación en línea, recordatorio del día anterior (`salud:recordar-citas`, cada hora, solo citas con `origen` = `Salud::identidad()`) y «faltan N turnos» (`citas.aviso_turnos_antes`). Vacunas (`Services/RecordatorioVacunas`, `salud:recordar-vacunas`): el centro de registro del niño, uno por mes. Historia Clínica (`Services/RecordatorioControles`, `salud:recordar-controles`, diario): el día antes del `proximo_control` prenatal, de puerperio o de crecimiento, sin decir qué control es. Cada módulo nombra sus tipos con `registrarTipo()` para la pantalla `/avisos` (Gate `avisos.ver`).

### Portal del paciente (Etapa 6)

- Público en `/ficha`, solo en el central (`SoloCentral`). Rutas en `modulos/Citas/routes/portal.php`, lógica en `Services/Portal` (`ReservaEnLinea`, `SesionPortal`), vistas `citas::portal.*` (layout propio para el celular).
- El paciente se identifica con CI y fecha de nacimiento; si no existe, se registra y el registro se crea junto con su primera ficha. Nunca reveles si un carnet está registrado (mismo camino y mensajes genéricos).
- Captcha propio (`App\Support\Captcha`), campo trampa `sitio_web`, límite por carnet con llave HMAC y límites por IP (`portal`, `portal-identificar`, `portal-reservar`).
- Comprobante sin nombre ni CI; la imagen PNG se genera en el navegador a partir de un SVG (`resources/js/descarga-imagen.js`).
- Avisos al paciente: ver «Avisos por SMS o WhatsApp (Etapa 14)».

## QR firmado (validación sin internet)

```
SERVIDOR CENTRAL                              CENTRO DE SALUD (sin internet)
┌─────────────────────┐                       ┌─────────────────────────────┐
│ Crea la cita        │                       │ Escanea el QR               │
│ Datos + CI + CLAVE  │   QR al paciente      │ Recalcula la firma con la   │
│ = firma             │ ────────────────────► │ MISMA CLAVE (ya guardada)   │
│ Genera el QR        │  (WhatsApp, impreso)  │ ¿Coinciden? → cita válida   │
└─────────────────────┘                       └─────────────────────────────┘
```

**El QR no contiene datos personales.** El CI entra en el cálculo de la firma, pero no viaja en el QR:

```
QR:     SV1|cita_id|centro|fecha|hora|firma
firma = HMAC-SHA256("SV1|cita_id|centro|fecha|hora|CI", clave_del_centro)
        → truncada a 12 bytes, codificada en base64url
```

Flujo de validación en ventanilla:

1. **Formato** y versión (`SV1`).
2. **Centro** y **fecha** (debe ser este centro y hoy).
3. **Obtener el CI:**
   - *Caso normal:* la cita ya está sincronizada en la base local; se toma el CI de ahí y se muestran nombre y CI para compararlos con el carnet físico.
   - *Caso excepcional (cita no sincronizada):* el personal **escribe el CI del carnet físico**.
4. **Firma:** se recalcula con ese CI y se compara con `hash_equals`. Si coincide, la cita es auténtica **y** pertenece a esa persona.
5. **Uso único:** se registra en `cit_qr_usados`; si ya estaba, se rechaza.
6. El QR válido se convierte en un **turno** de la cola.

Reglas:

- **Una clave por centro** (`base64:` + 32 bytes). En el central se guarda cifrada en `cit_claves_qr`; en el local va en `.env` (`SALUD_QR_KEY`). Nunca se escribe en el código ni se sube a Git. Se genera, instala y rota con `php artisan salud:qr-clave`; al rotar, la anterior (`SALUD_QR_KEY_ANTERIOR`) sigue validando pero ya no firma.
- **Documento que se firma:** CI + complemento, sin expedición, en mayúsculas y sin separadores (`FirmaQr::documentoDe`); para quien no tiene CI, su código temporal.
- Junto al QR se muestra un **código corto de respaldo** (`XXXX-XXXX`, alfabeto de Crockford, derivado de otro HMAC). Solo valida citas que ya están en la base local.
- La lógica vive en `modulos/Citas/Services/Qr/` (`FirmaQr`, `ValidadorQr`, `CanjeadorQr`, `ClavesQr`) y tiene pruebas para: firma válida, campo alterado, CI equivocado, otro centro, otra fecha, QR ya usado y clave equivocada (`QrTest`).
- Las reservas pasan por `ReservadorCitas`, que solo asigna los cupos del canal de su servidor (local: presencial y prioridad; central: en línea).
- La cámara del navegador solo funciona en `localhost` o con https; en la red del centro se usa el lector USB o el código corto.

## Convenciones

- **Idioma:** los nombres del dominio, la interfaz, los comentarios y los mensajes de commit van en español (`Cita`, `Cupo`, `Turno`, `Paciente`, `Centro`). Lo propio de Laravel (`create`, `store`, `HasUuids`) se mantiene en inglés.
- **Glosario:** *centro* = establecimiento de salud; *servicio* = especialidad o consultorio; *cupo* = espacio de atención en una agenda; *cita* = cupo asignado a un paciente; *turno* = número en la cola del día (p. ej. `A-015`); *ficha* = término popular para cita o turno (úsalo en la interfaz para el paciente).
- **Estructura:** lógica de negocio en `Services/` y controladores delgados. Validación con Form Requests. Autorización con Policies.
- **Roles** (`spatie/laravel-permission`, enum `App\Enums\Rol`): `admin_central`, `admin_centro`, `admision` (ventanilla), `medico`, `enfermeria`, `pantalla` (solo lectura de cola), `farmacia`, `municipio` (solo en el central: consolidado de su municipio, con `ambito_departamento` y `ambito_municipio` en `users`; `Rol::sinCentro()`). Cada módulo puede agregar permisos propios. Un rol nuevo se agrega al enum y lo crea en las instalaciones en uso la migración `crear_roles_nuevos` (en una base nueva, `RolesSeeder`).
- **Datos por centro:** todo lo que pertenece a un centro lleva `centro_id`. Su Policy extiende `App\Policies\PoliticaDeCentro` (solo el `admin_centro` de ese mismo centro), y los controladores filtran siempre por `$request->user()->centro_id`. Los pacientes son la excepción: se comparten entre centros.
- **Auditoría:** los modelos con datos de personas o de configuración usan el trait `App\Models\Concerns\Auditable`. Las consultas de datos sensibles se registran a mano con `Auditoria::registrar('ver', $modelo)`. Nunca se guardan valores, solo nombres de campos.
- **Catálogos fijos** (departamentos, tipos de centro, profesiones, idiomas, sexo, roles) son enums en `app/Enums` con el trait `ConEtiquetas` (`etiqueta()`, `opciones()`, `valores()`). No repitas sus etiquetas en las vistas.
- **Modo estricto de Eloquent** activo fuera de producción: carga las relaciones con `with()`; una relación sin cargar en una lista lanza error.
- **Vistas:** usa los componentes de `resources/views/components` (`x-layouts.app`, `x-encabezado`, `x-formulario`, `x-campo`, `x-seleccion`, `x-casilla`, `x-boton`, `x-tabla`, `x-estado`). Textos de validación en `lang/es`.
- **Factories y seeders de un módulo:** van en `modulos/<Nombre>/database/factories|seeders` con espacio de nombres en minúscula (`Modulos\Citas\database\factories`), porque Windows no distingue `database` de `Database`. Los seeders de un módulo se registran en su ServiceProvider con una etiqueta: `salud.seeders-base` para datos necesarios en producción (los ejecuta `DatabaseSeeder`; p. ej. feriados) y `salud.seeders-demo` para datos de demostración (los ejecuta `DemoSeeder`).
- **Configuración de un módulo:** en `modulos/<Nombre>/config/<nombre>.php`, cargada con `mergeConfigFrom` (p. ej. `config('citas.hora_corte')`).
- **Fechas y hora:** zona `America/La_Paz`. El carnet de identidad (CI) se guarda como texto, con complemento opcional (p. ej. `7845123-1B`) y expedición (`LP`, `CB`, `SC`…).
- **Interoperabilidad:** datos clínicos con CIE-10 y nombres alineados con HL7 FHIR. Medicamentos según la LINAME.

## Comandos

```bash
composer install && npm install
php artisan migrate:fresh --seed # base desde cero + datos de demostración (contraseña: salud2026)
composer run dev                 # servidor + vite + cola
php artisan test                 # pruebas
php artisan salud:generar-cupos  # generar la agenda (--dias=14)
php artisan salud:liberar-cupos  # pasar a ventanilla los cupos en línea no reservados
php artisan salud:qr-clave       # generar o rotar la clave QR (local: en .env; central: --centro=CS-045)
php artisan schedule:work        # correr las tareas programadas en desarrollo
php artisan salud:sync           # sincronizar ahora con el central (--completo: bajada desde cero)
php artisan salud:sync-token CS-001  # (central) emitir el token de un centro (--revocar)
php artisan salud:usuario director.cs045 --rol=admin_centro  # primera cuenta de una instalación nueva
php artisan salud:verificar      # revisar la instalación (configuración, tareas, respaldos, sincronización)
php artisan salud:respaldo       # respaldo cifrado de la base (--generar-clave para crear la clave)
php artisan salud:restaurar archivo.sql.gz.cif  # restaurar (--base=otra, --descifrar-en=archivo.sql.gz)
php artisan salud:cie10 cie10.csv  # cargar o actualizar el catálogo CIE-10 oficial (sin archivo: el básico)
php artisan salud:liname liname.csv  # cargar o actualizar el catálogo de medicamentos (sin archivo: el básico)
php artisan salud:oms tabla.txt --indicador=peso_edad --sexo=F  # importar una tabla LMS de la OMS (o un CSV indicador;sexo;x;l;m;s)
php artisan salud:pai esquema.csv  # cargar o actualizar el esquema de vacunación (sin archivo: el de referencia)
php artisan salud:suplementos esquema.csv  # cargar o actualizar el esquema de suplementos del menor de 5 años (sin archivo: el de referencia)
php artisan salud:avisos --prueba=71234567  # mandar un aviso de prueba por el primer canal activo (--canal=sms)
php artisan salud:cifras         # (centro) calcular las cifras del consolidado municipal (--meses=2 --semanas=3)
```

La base de datos de desarrollo es `salud_view` y la de pruebas `salud_view_test`, ambas en el MariaDB de XAMPP (usuario `root`, sin contraseña, solo en local). MySQL tiene que estar iniciado en el panel de XAMPP.

**Seguridad en XAMPP:** el proyecto está dentro de `htdocs`, así que Apache lo sirve en `http://localhost/Salud_View/`. El `.htaccess` de la raíz bloquea los archivos ocultos y redirige todo a `public/`. No lo borres: sin él, Apache sirve `.env` con la clave de la aplicación.

**Lentitud de Composer en esta PC:** `composer dump-autoload` / `install` pueden tardar varios minutos (Windows Defender revisa cada archivo de `vendor/`). Ejecútalos en segundo plano con `COMPOSER_DISABLE_NETWORK=1` cuando no necesiten descargar nada.

## Al trabajar en este repositorio

- Toda funcionalidad nueva de cola o validación debe probarse con la red **desconectada**: comprueba que no haga llamadas externas.
- Cambios en el formato del QR o en el protocolo de sincronización: sube la versión (`SV2`, `/api/v2`) y mantén la anterior funcionando mientras haya centros que la usen.
- Antes de agregar una dependencia, comprueba su licencia y su peso.
- No importes clases de un módulo desde el núcleo ni desde otro módulo: usa eventos o interfaces del núcleo.
- Al terminar una etapa o un entregable, actualiza su estado en `docs/ETAPAS.md`.
