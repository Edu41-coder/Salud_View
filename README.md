# Salud View

Sistema modular de gestión para centros de salud públicos de Bolivia (1er y 2do nivel).

Primer módulo: **Citas**, con colas mixtas (en línea + presencial) y validación de citas por **QR firmado que funciona sin internet**. Segundo módulo: **Historia Clínica** (consulta con signos vitales, CIE-10 y receta; preconsulta de enfermería, control prenatal y crecimiento del niño con el puntaje Z de la OMS). Tercero: **Farmacia** (entrega de recetas por lote, kárdex y alertas de stock y vencimiento). Además, **reportes para el SNIS**: producción de consulta externa, morbilidad CIE-10, vigilancia epidemiológica semanal y movimiento de medicamentos, solo con cifras y exportables a Excel, y un **consolidado municipal** en el servidor central que suma las cifras de todos los centros del municipio. Módulos clínicos opcionales: **Odontología** (odontograma e índices CPO-D/ceo-d), **Vacunas** (carnet del PAI compartido entre los centros del municipio) y **Referencias** (referencia y contrarreferencia entre centros). Y **avisos por SMS o WhatsApp** al paciente que los acepta (confirmación y recordatorio de fichas, «faltan 3 turnos», vacunas pendientes), con una cola que funciona sin internet.

> Estado: etapas 0 a 14 terminadas; piloto en campo pendiente (Etapa 7). Plan completo en [docs/ETAPAS.md](docs/ETAPAS.md).

## Principios

- **El centro de salud nunca depende de internet para atender.** Ventanilla, cola, pantalla de turnos y validación de QR funcionan solo con la red local.
- **Software libre** (AGPL-3.0), sin servicios cerrados obligatorios ni recursos de CDN.
- **Hardware modesto:** corre en una PC básica con XAMPP.

## Requisitos

| Herramienta | Versión | Dónde se necesita |
|---|---|---|
| PHP | 8.3 o superior | Desarrollo y centros |
| MariaDB / MySQL | MariaDB 10.11+ | Desarrollo y centros |
| Composer | 2.x | Desarrollo y centros |
| Node.js | LTS | **Solo desarrollo** (compilar estilos) |

XAMPP trae PHP, MariaDB y Apache.

## Instalación (desarrollo)

```bash
composer install
npm install
cp .env.example .env          # en PowerShell: copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed  # crea la base con datos de demostración
npm run build
php artisan serve             # http://localhost:8000
```

Para desarrollar con recarga automática de estilos: `composer run dev`.

Cuentas de demostración (contraseña `salud2026`, solo fuera de producción):

| Usuario | Rol |
|---|---|
| `admin` | Administrador central |
| `municipio` | Responsable municipal de salud (La Paz; consolidado en el central) |
| `admin.centro` | Administrador del centro CS-001 |
| `ventanilla` | Admisión |
| `pantalla` | Pantalla de turnos |
| `dra.mamani`, `dr.condori`, `dra.vargas`, `dr.choque` | Médicos |
| `enf.ticona` | Enfermería (preconsulta, control prenatal y crecimiento) |

Pruebas (requieren la base `salud_view_test` en MariaDB):

```bash
php artisan test
```

## Configuración

En el archivo `.env`:

| Variable | Valores | Para qué |
|---|---|---|
| `SALUD_MODO` | `central` / `local` | `central`: servidor en la nube. `local`: servidor dentro del centro de salud |
| `SALUD_CENTRO` | p. ej. `CS-045` | Código del centro (obligatorio en modo local) |
| `SALUD_MODULOS` | p. ej. `citas,historia,farmacia` | Módulos activos, separados por comas (`citas`, `historia`, `farmacia`, `odontologia`, `vacunas`, `referencias`) |
| `SALUD_FARMACIA_DIAS_ALERTA` | `90` | Días antes del vencimiento en que un lote aparece «por vencer» |
| `SALUD_QR_KEY` | `base64:…` | Clave con la que el centro firma y valida los QR. Se genera con `php artisan salud:qr-clave`. Nunca se sube a Git |
| `SALUD_QR_KEY_ANTERIOR` | `base64:…` | Clave anterior tras una rotación: sigue validando los QR ya entregados |
| `SALUD_RED_CLAVE` | `base64:…` | Igual en toda la red (central y centros): deriva el id de los pacientes con CI para que no se dupliquen. Nunca se sube a Git |
| `SALUD_SYNC_URL` | `https://central.ejemplo.bo` | Solo en modo local: dirección del servidor central. Vacía = sin sincronización |
| `SALUD_SYNC_TOKEN` | `1\|…` | Solo en modo local: token del centro, emitido en el central con `php artisan salud:sync-token CS-001` |
| `SALUD_NOTIFICACIONES` | p. ej. `sms` o `whatsapp,sms` | Canales de aviso al paciente, en orden de preferencia (`sms`, `whatsapp`, `simulado`). Vacío = sin avisos. Ver [docs/INSTALACION.md](docs/INSTALACION.md) (5.5) |
| `SALUD_NOTIFICACIONES` | `sms,whatsapp` | Canales de aviso al paciente activos (vacío = ninguno; todavía no hay canales instalados) |
| `SALUD_CITAS_MAX_ACTIVAS` | `3` | Fichas pendientes que puede tener una persona a la vez en el portal |
| `SALUD_RESPALDO_CARPETA` | `D:\respaldos-salud-view` | Dónde se guardan los respaldos cifrados (fuera de htdocs, mejor en otro disco) |
| `SALUD_RESPALDO_CLAVE` | `base64:…` | Clave de cifrado de los respaldos (`php artisan salud:respaldo --generar-clave`). Se guarda también en papel. Nunca se sube a Git |
| `SALUD_RESPALDO_DIAS` / `SALUD_RESPALDO_HORA` | `30` / `23:00` | Cuántos días se conservan y a qué hora se respalda |

## Estructura

```
app/        Núcleo compartido (pacientes, centros, personal, usuarios, sincronización)
modulos/    Módulos activables por centro (Citas, HistoriaClinica, Farmacia, Odontologia, Vacunas, Referencias)
docs/       Etapas de desarrollo y modelo de datos
```

## Seguridad en XAMPP

Si el proyecto está dentro de `htdocs`, el archivo `.htaccess` de la raíz impide que Apache sirva `.env`, `vendor/` o el código fuente: todo se redirige a `public/`. En producción se recomienda un VirtualHost con `DocumentRoot` apuntando a `public/`.

## Licencia

[GNU Affero General Public License v3.0 o posterior](LICENSE). Quien modifique este sistema y lo ofrezca como servicio web debe publicar sus cambios bajo la misma licencia.
