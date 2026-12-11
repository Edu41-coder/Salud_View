# Guía de instalación del servidor del centro — Salud View

Para el técnico del municipio. Instala Salud View en la PC servidor de un centro de salud (modo **local**), que atiende **sin internet**: ventanilla, consultorios, pantalla de turnos, tickets y validación de QR.

Tiempo estimado: 3 a 4 horas por centro, más la prueba con el personal.

---

## 1. Hardware mínimo por centro

| Equipo | Mínimo | Para qué | Observaciones |
|---|---|---|---|
| PC o mini-PC servidor | Procesador de 4 núcleos, 8 GB de RAM, disco SSD de 256 GB, Windows 10/11 de 64 bits | Corre Salud View (Apache, PHP y MariaDB) | Encendida todo el horario de atención. Puede ser también la PC de ventanilla. |
| Router o switch | 1, con puertos libres o WiFi | Red interna del centro | **No necesita internet** para atender. |
| UPS (respaldo eléctrico) | 600 VA | Evita que un corte de luz dañe la base de datos | Muy recomendable. |
| PC de ventanilla | Cualquier PC con navegador | Admisión | Chrome o Edge actualizados. |
| Impresora térmica de tickets | 80 mm, USB | Ticket del turno y comprobante de reserva | Con controlador para Windows. |
| Lector USB de QR | Modo teclado («HID»), lee códigos 2D | Validar las citas con QR | Debe leer QR en pantallas de celular, no solo en papel. |
| TV para la sala de espera | 32" o más, con HDMI | Pantalla de turnos | Con una mini-PC o un TV box con navegador. Parlantes para el aviso con voz. |
| PC o celular del consultorio | Cualquier equipo con navegador | El médico llama y cierra los turnos | Uno por consultorio. |
| Tablet (opcional) | 8" o más, con navegador | Encuesta de satisfacción en la sala de espera | Fija a la pared o en un soporte. |
| Disco externo USB | 64 GB o más | Copia de los respaldos | Se guarda fuera del centro una vez por semana. |

---

## 2. Preparar el servidor

### 2.1 Red

1. Dale al servidor una **IP fija** en la red del centro (por ejemplo `192.168.1.10`), en Windows (Configuración → Red → Propiedades → Editar asignación de IP) o con una reserva en el router.
2. En el Firewall de Windows, permite el puerto **80** solo en la red **privada**. No abras el puerto 3306 (MariaDB).

### 2.2 XAMPP

1. Instala **XAMPP para Windows con PHP 8.3 o superior** en `C:\xampp` (solo Apache, MySQL y PHP; no hacen falta FileZilla, Mercury ni Tomcat).
2. Abre el **XAMPP Control Panel como administrador** y marca la casilla **Svc** de Apache y de MySQL: así se instalan como servicios de Windows y arrancan solos al encender la PC.
3. En `C:\xampp\php\php.ini`, verifica que estas líneas estén **sin** punto y coma al inicio:

   ```ini
   extension=fileinfo
   extension=mbstring
   extension=openssl
   extension=pdo_mysql
   extension=zip
   ```

4. En `C:\xampp\mysql\bin\my.ini`, dentro de `[mysqld]`, asegúrate de que MariaDB solo escuche en el propio equipo:

   ```ini
   bind-address = 127.0.0.1
   ```

5. Reinicia Apache y MySQL.

### 2.3 Base de datos y usuario propio

XAMPP trae al usuario `root` **sin contraseña**: hay que cerrarlo. Abre una consola en `C:\xampp\mysql\bin` y entra con `mysql -u root`:

```sql
-- 1. Contraseña para root (anótala en el sobre de claves, ver sección 6).
ALTER USER 'root'@'localhost' IDENTIFIED BY 'una-contraseña-larga-para-root';

-- 2. Base y usuario propios de Salud View (otra contraseña distinta).
CREATE DATABASE salud_view CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'salud_view'@'localhost' IDENTIFIED BY 'otra-contraseña-larga';
GRANT ALL PRIVILEGES ON salud_view.* TO 'salud_view'@'localhost';
FLUSH PRIVILEGES;
```

Después de esto, phpMyAdmin pedirá la contraseña de root.

---

## 3. Instalar Salud View

### 3.1 Copiar los archivos

El equipo de Salud View entrega un **paquete listo** (`salud-view-x.y.z.zip`) que ya incluye las librerías (`vendor/`) y la interfaz compilada (`public/build/`). En el servidor **no** hace falta instalar Composer, Node.js ni Git.

1. Descomprime el paquete en **`C:\SaludView`** (fuera de `C:\xampp\htdocs`, para que Apache no sirva el código ni el archivo `.env`).
2. Comprueba que existan `C:\SaludView\artisan`, `C:\SaludView\vendor` y `C:\SaludView\public\build\manifest.json`.

> **Para el equipo de Salud View — cómo se arma el paquete:** desde una copia limpia del repositorio, `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`, y se comprime todo **sin** `.env`, `node_modules/`, `tests/`, `storage/logs/*` ni `.git/`.

### 3.2 Configurar Apache

Edita `C:\xampp\apache\conf\extra\httpd-vhosts.conf` y agrega al final:

```apache
<VirtualHost *:80>
    ServerName salud.local
    DocumentRoot "C:/SaludView/public"
    <Directory "C:/SaludView/public">
        AllowOverride All
        Require all granted
    </Directory>
    ErrorLog "logs/salud-view-error.log"
</VirtualHost>
```

Verifica que en `C:\xampp\apache\conf\httpd.conf` estén activas (sin `#`) las líneas `LoadModule rewrite_module modules/mod_rewrite.so` e `Include conf/extra/httpd-vhosts.conf`. Reinicia Apache.

Como es el primer (y único) VirtualHost, responde a cualquier dirección: desde otra PC de la red se entra con `http://192.168.1.10/`.

### 3.3 Archivo de configuración `.env`

1. Copia `C:\SaludView\.env.example` como `C:\SaludView\.env` y edítalo con el Bloc de notas:

   ```ini
   APP_NAME="Salud View"
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=http://192.168.1.10

   DB_CONNECTION=mariadb
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=salud_view
   DB_USERNAME=salud_view
   DB_PASSWORD=otra-contraseña-larga

   SALUD_MODO=local
   SALUD_CENTRO=CS-045          # código que el central le dio a este centro
   SALUD_MODULOS=citas,historia,farmacia  # opcionales: historia, farmacia, odontologia, vacunas, referencias

   SALUD_RED_CLAVE=             # la entrega el central: igual en toda la red (obligatoria con referencias)
   SALUD_SYNC_URL=              # https://… del servidor central (vacío = sin sincronización)
   SALUD_SYNC_TOKEN=            # lo genera el central: php artisan salud:sync-token CS-045

   SALUD_NOTIFICACIONES=        # avisos por SMS o WhatsApp (opcional): ver sección 5.5

   SALUD_RESPALDO_CARPETA=D:\respaldos-salud-view
   SALUD_RESPALDO_CLAVE=        # ver sección 6
   ```

2. Abre una consola (cmd) en `C:\SaludView`. En adelante, `php` es `C:\xampp\php\php.exe` (agrégalo al PATH o escribe la ruta completa).

   ```bat
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --force
   ```

   `db:seed` carga solo los datos base (roles, servicios, feriados). En producción **no** crea los datos de demostración.

### 3.4 Datos del centro

- **Con sincronización:** el centro, sus servicios y el catálogo bajan del central. Ejecuta una vez `php artisan salud:sync` y revisa que no muestre errores.
- **Sin sincronización todavía:** el centro tiene que existir en la base antes de seguir. Lo crea el administrador central (en el central) o el equipo de Salud View durante la instalación.

### 3.5 Clave de los QR

Las citas con QR se firman con una clave del centro que **también** tiene el central.

- El central la genera: `php artisan salud:qr-clave --centro=CS-045` (en el servidor central) y la entrega por un medio seguro (en persona o en papel, nunca por chat o correo sin cifrar).
- En el centro se instala: `php artisan salud:qr-clave --clave=base64:…`.

### 3.6 Catálogo CIE-10 (si se usa la historia clínica)

La instalación trae un catálogo básico (unos 140 diagnósticos frecuentes del primer nivel). Carga el catálogo oficial completo de la CIE-10 en un CSV con dos columnas, código y descripción (`J06.9;Infección aguda de las vías respiratorias superiores`), por ejemplo el que usa el SNIS:

```bat
php artisan salud:cie10 C:\instalacion\cie10.csv
```

Acepta `;`, `,` o tabulador, con o sin encabezado, en UTF-8 o como lo guarda Excel, y códigos con o sin punto. Se puede repetir para actualizarlo: agrega y corrige, nunca borra.

#### Tablas de crecimiento de la OMS

Para el **puntaje Z** del control de crecimiento hacen falta las tablas LMS de los patrones de crecimiento infantil de la OMS. No vienen con Salud View (son datos de referencia clínica y deben venir de la fuente oficial): descarga de la página de la OMS sobre los patrones de crecimiento infantil las **tablas expandidas** (por día de edad o por centímetro, con las columnas L, M y S) de niñas y niños (guárdalas como texto o CSV si vienen en Excel), e impórtalas una por una:

```bat
php artisan salud:oms C:\instalacion\oms\peso-edad-ninas.txt --indicador=peso_edad --sexo=F
php artisan salud:oms C:\instalacion\oms\talla-edad-ninos.txt --indicador=talla_edad --sexo=M
php artisan salud:oms C:\instalacion\oms\peso-longitud-ninas.txt --indicador=peso_longitud --sexo=F
php artisan salud:oms C:\instalacion\oms\peso-estatura-ninos.txt --indicador=peso_estatura --sexo=M
```

Son 4 indicadores × 2 sexos = 8 archivos (peso para la edad, longitud/talla para la edad, peso para la longitud y peso para la estatura). También acepta un CSV único con las columnas `indicador;sexo;x;l;m;s`. Repetir la importación reemplaza las filas, no las duplica. Sin las tablas, los controles se guardan sin puntaje y `salud:verificar` lo avisa.

#### Esquema de vacunación (si se usan las vacunas)

El módulo de vacunas trae un esquema **de referencia** (`modulos/Vacunas/database/seeders/esquema-pai.csv`), que se carga con `php artisan db:seed`. **Revísalo con el PAI del SEDES** antes de usarlo. Si cambia, prepara un CSV con las columnas `vacuna;nombre;protege;dosis;etiqueta;edad_dias;edad_maxima_dias;sexo` (edad en días; `edad_dias` vacío = a demanda) y cárgalo:

```bat
php artisan salud:pai C:\instalacion\esquema-pai.csv
```

El archivo reemplaza el esquema completo: las dosis que no estén en él dejan de mostrarse en el carnet (las ya aplicadas se conservan). Debe ser **el mismo en todos los centros del municipio**, porque el carnet se comparte entre ellos.

#### Esquema de suplementos del menor de 5 años

La historia clínica trae un esquema **de referencia** de vitamina A, micronutrientes («chispitas») y hierro (`modulos/HistoriaClinica/database/seeders/suplementos-referencia.csv`), que se carga con `php artisan db:seed`. **Revísalo con el programa de nutrición del SEDES** antes de usarlo. Si cambia, prepara un CSV con las columnas `suplemento;nombre;dosis;etiqueta;cantidad;edad_dias;edad_maxima_dias` (edades en días) y cárgalo:

```bat
php artisan salud:suplementos C:\instalacion\suplementos.csv
```

El archivo reemplaza el esquema; las entregas ya registradas se conservan. Los plazos sugeridos para el próximo control (prenatal y de crecimiento) están en `modulos/HistoriaClinica/config/historia.php` (`proximo_control`): revísalos también con la norma vigente. El aviso del día antes (`salud:recordar-controles`, a las 09:00) se apaga con `SALUD_HISTORIA_RECORDAR_CONTROLES=false`.

#### Módulos opcionales

Cada módulo se activa o se quita en `SALUD_MODULOS` sin tocar los demás. Después de agregar uno, corre `php artisan migrate` (crea sus tablas) y `php artisan optimize`. Al quitarlo, sus tablas quedan en la base sin uso.

- `odontologia`: necesita una ficha de personal con la profesión odontología.
- `vacunas`: el carnet se comparte con los centros del mismo municipio por medio del central.
- `referencias`: necesita `SALUD_RED_CLAVE` (cifra las hojas que viajan entre centros) y la sincronización configurada; sin ellos, solo sirve para referencias impresas. `salud:verificar` avisa si falta la clave.

### 3.7 Catálogo de medicamentos (si se usa la farmacia)

Viene un catálogo básico (unos 40 medicamentos del primer nivel, sin código). Para cargar la LINAME completa, prepara un CSV con las columnas `codigo;nombre_generico;concentracion;forma_farmaceutica;unidad`:

```bat
php artisan salud:liname C:\instalacion\liname.csv
```

Un medicamento que ya está (mismo código, o mismo nombre, concentración y forma) se actualiza; nunca se borra ninguno. Después, el responsable de farmacia registra el saldo inicial con un ingreso.

### 3.8 Primera cuenta

```bat
php artisan salud:usuario director.cs045 --nombre="Nombre del Director" --rol=admin_centro
```

Pide la contraseña dos veces (no se ve al escribir). Con esa cuenta el director crea las demás desde **Usuarios** (ventanilla, médicos, pantalla).

**En el servidor central** (no en el centro), la cuenta del responsable municipal de salud la crea el administrador central desde **Usuarios**, o con:

```bat
php artisan salud:usuario salud.lapaz --nombre="Nombre" --rol=municipio --departamento=LP --municipio="La Paz"
```

El municipio se escribe igual que en la ficha de los centros. Para que el central muestre el **consolidado**, activa en su `.env` los mismos módulos que usan los centros (p. ej. `SALUD_MODULOS=citas,historia,farmacia,odontologia,vacunas,referencias`). El central también necesita `SALUD_RED_CLAVE` si se usan las referencias.

### 3.9 Optimizar

```bat
php artisan optimize
```

**Importante:** después de cambiar el `.env`, ejecuta `php artisan optimize` otra vez. Si no, el sistema sigue usando la configuración anterior.

---

## 4. Tareas programadas

Salud View genera la agenda cada noche, pasa a la ventanilla los cupos en línea que nadie reservó, sincroniza cada 2 minutos, calcula a las 22:15 las cifras del consolidado municipal (solo números), hace el respaldo a las 23:00 y, si hay avisos activos, envía los SMS o WhatsApp cada minuto. Para eso, Windows tiene que ejecutar un comando **cada minuto**.

En una consola **como administrador**:

```bat
schtasks /Create /TN "Salud View - tareas" /SC MINUTE /MO 1 /RU SYSTEM /RL HIGHEST ^
  /TR "C:\xampp\php\php.exe C:\SaludView\artisan schedule:run"
```

Se ejecuta oculto, aunque nadie haya iniciado sesión. Para comprobarlo, espera dos minutos y corre `php artisan salud:verificar`: «Tareas programadas» debe decir **bien**.

---

## 5. Equipos del centro

### 5.1 Pantalla de turnos (TV)

1. En el equipo conectado a la TV, crea un acceso directo que abra el navegador en modo quiosco, sin barras y con sonido:

   ```text
   "C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe" --kiosk http://192.168.1.10/citas/pantalla --edge-kiosk-type=fullscreen --autoplay-policy=no-user-gesture-required
   ```

2. Ingresa una vez con la cuenta de rol **pantalla** (el navegador recuerda la sesión) y pulsa **Activar sonido**.
3. Pon el acceso directo en la carpeta de inicio (`Win + R` → `shell:startup`) y desactiva la suspensión y el protector de pantalla.
4. Para salir del modo quiosco: `Alt + F4`.

La pantalla muestra solo números de turno y consultorios, nunca nombres. Si pierde la conexión con el servidor, lo indica en rojo y se recupera sola.

### 5.2 Impresora térmica

1. Instala el controlador y configúrala como **impresora predeterminada** de la PC de ventanilla, con papel de 80 mm.
2. Para imprimir el ticket sin ventana de confirmación, abre el navegador de ventanilla con `--kiosk-printing`:

   ```text
   "C:\Program Files\Google\Chrome\Application\chrome.exe" --kiosk-printing http://192.168.1.10/
   ```

3. Prueba: emite una ficha y pulsa **Imprimir ticket**. Si sale con márgenes, en la impresión del navegador pon «Márgenes: ninguno» una vez (queda guardado).

### 5.3 Lector USB de QR

1. Configúralo en modo **teclado (HID)** con **Enter** al final de cada lectura (viene en el manual del lector, con códigos de configuración).
2. La **distribución de teclado** del lector tiene que coincidir con la de Windows (normalmente **español latinoamericano**). Si no coincide, el lector escribe mal `|`, `-` y `_`, y todos los QR salen «inválidos».
3. Prueba: en **Validar cita con QR**, lee un comprobante de prueba. Si el texto que aparece no empieza con `SV1|`, revisa la distribución de teclado.

La cámara del navegador solo funciona en el propio servidor (`localhost`) o con https. En la red del centro se usa el lector USB o el **código corto** del comprobante.

### 5.4 Tablet de la encuesta (opcional)

Abre `http://192.168.1.10/citas/encuesta` con una cuenta de rol **pantalla**, en modo pantalla completa. Las respuestas son anónimas y alimentan el indicador de satisfacción.

### 5.5 Avisos por SMS o WhatsApp (opcional)

Salud View puede avisar al paciente que **aceptó** recibir avisos (se pregunta en ventanilla y en el portal): confirmación de la ficha en línea, recordatorio el día anterior, «faltan 3 turnos» y vacunas pendientes de sus hijos. Los avisos esperan en una cola: sin internet o con el canal caído, se reintentan solos; la atención nunca se detiene. Salen de 08:00 a 20:00 (`SALUD_AVISOS_DESDE`, `SALUD_AVISOS_HASTA`).

Se activan en `.env` con `SALUD_NOTIFICACIONES`, en orden de preferencia (si el primero falla, prueba el siguiente): `SALUD_NOTIFICACIONES=whatsapp,sms`.

**SMS con un celular Android (recomendado para empezar).** Funciona **sin internet**, por la red del centro, y cuesta lo que el plan del chip.

1. Un celular Android con un chip con saldo o plan de SMS, siempre cargando y conectado al Wi-Fi del centro, con **IP fija** (resérvala en el router).
2. Instala la aplicación libre **SMS Gateway for Android** (licencia Apache-2.0; desde su página oficial o F-Droid) y activa el **servidor local**. Anota la dirección, el usuario y la contraseña que muestra.
3. En el `.env` del servidor:

   ```
   SALUD_NOTIFICACIONES=sms
   SALUD_SMS_FORMATO=android
   SALUD_SMS_URL=http://192.168.1.50:8080/message
   SALUD_SMS_USUARIO=sms
   SALUD_SMS_CLAVE=la-contraseña-de-la-aplicacion
   ```

   Revisa en la aplicación que la ruta sea `/message` y que acepte `{"message": …, "phoneNumbers": […]}`; si tu versión usa otra, cambia `SALUD_SMS_URL`.

**SMS por un proveedor.** Con `SALUD_SMS_FORMATO=json`, Salud View envía `POST SALUD_SMS_URL` con `{"to": "+591…", "text": "…"}` y `SALUD_SMS_CLAVE` como token `Bearer`. Si el proveedor usa otra API, un técnico agrega una clase que implemente `App\Notificaciones\CanalNotificacion` (unas 30 líneas).

**WhatsApp Business (Cloud API).** Necesita internet, una cuenta de WhatsApp Business del municipio y un número propio.

1. En la plataforma de Meta para desarrolladores crea la aplicación de WhatsApp, registra el número y genera un **token permanente** (usuario del sistema).
2. Crea y espera la aprobación de una **plantilla** de categoría *utilidad*, idioma *español*, nombre `aviso_salud`, con el cuerpo `{{1}}` (un solo parámetro: Salud View pone ahí el texto del aviso).
3. En el `.env`:

   ```
   SALUD_NOTIFICACIONES=whatsapp,sms
   SALUD_WHATSAPP_TOKEN=el-token
   SALUD_WHATSAPP_NUMERO_ID=el-id-del-numero
   SALUD_WHATSAPP_PLANTILLA=aviso_salud
   ```

**Probar.** Después de `php artisan optimize`:

```bat
php artisan salud:avisos --prueba=71234567 --canal=sms
```

Debe llegar «Salud View: aviso de prueba». `salud:verificar` muestra si falta algún dato, y el administrador ve el estado en **Avisos**. Para capacitar sin enviar mensajes, usa `SALUD_NOTIFICACIONES=simulado`.

Notas: las fichas en línea las confirma y recuerda el **central** (configura ahí el canal si se usa el portal); las de ventanilla, el «faltan 3 turnos» y las vacunas, el **centro**. El número y el texto se borran de la cola al enviar.

---

## 6. Respaldos

El respaldo diario (23:00) guarda toda la base **cifrada** en `SALUD_RESPALDO_CARPETA` y borra los de más de 30 días (siempre deja el último).

1. Genera la clave:

   ```bat
   php artisan salud:respaldo --generar-clave
   ```

   Copia la línea `SALUD_RESPALDO_CLAVE=…` al `.env` y ejecuta `php artisan optimize`.

2. **Sobre de claves.** Escribe en papel, dentro de un sobre cerrado que guarda el director fuera del servidor:
   - `SALUD_RESPALDO_CLAVE` (sin ella **no se puede restaurar ningún respaldo**),
   - `SALUD_QR_KEY`, `APP_KEY`, las contraseñas de MariaDB (`root` y `salud_view`).
   - **`APP_KEY` es imprescindible si se usa la historia clínica:** los textos clínicos se guardan cifrados con ella. Un respaldo restaurado sin la misma `APP_KEY` tiene las tablas, pero las consultas no se pueden leer. Nunca la cambies con `php artisan key:generate` en un centro en uso; si hay que rotarla, la anterior va en `APP_PREVIOUS_KEYS`.

3. Haz el primer respaldo a mano y comprueba que se creó:

   ```bat
   php artisan salud:respaldo
   ```

4. **Una vez por semana**, copia la carpeta de respaldos al disco externo y guárdalo fuera del centro (por ejemplo, en la oficina del municipio).

5. **Una vez al mes**, prueba que un respaldo se puede restaurar, en una base aparte:

   ```bat
   C:\xampp\mysql\bin\mysql -u root -p -e "CREATE DATABASE salud_view_prueba"
   php artisan salud:restaurar D:\respaldos-salud-view\salud-view-cs-045-AAAAMMDD-230000.sql.gz.cif --base=salud_view_prueba
   C:\xampp\mysql\bin\mysql -u root -p -e "DROP DATABASE salud_view_prueba"
   ```

   (El usuario `salud_view` necesita permiso sobre `salud_view_prueba`, o usa una cuenta con más permisos.)

**Restaurar de verdad** (servidor dañado): instala de nuevo con esta guía hasta el paso 3.3, pon en el `.env` las claves del sobre, y ejecuta `php artisan salud:restaurar ruta\del\respaldo.sql.gz.cif` (pide confirmación). Si el centro sincroniza, al reconectarse recibe del central lo que faltara.

Los respaldos contienen datos de salud: la carpeta no debe compartirse en red ni copiarse a servicios en la nube no autorizados.

---

## 7. Verificación final

```bat
php artisan salud:verificar
```

Revisa la configuración, la base de datos, las tareas programadas, los respaldos, la sincronización y el espacio en disco. **Todo tiene que estar en «bien»** (los «revisar» se explican en la columna Detalle). Los «falla» se corrigen antes de atender.

Lista de comprobación con el personal:

- [ ] Ventanilla: buscar un paciente, darle una ficha e imprimir el ticket.
- [ ] La TV muestra el turno y lo anuncia con voz al llamarlo.
- [ ] Consultorio: llamar, atender y finalizar.
- [ ] Validar un comprobante con el lector USB y con el código corto.
- [ ] Desconectar el cable de internet del router: todo lo anterior sigue funcionando.
- [ ] Apagar y encender el servidor: Apache, MySQL y las tareas arrancan solos.
- [ ] El primer respaldo existe y el sobre de claves está entregado.

---

## 8. Actualizar a una versión nueva

1. Avisa al personal y hazlo fuera del horario de atención.
2. `php artisan salud:respaldo` (respaldo previo).
3. `php artisan down` (muestra «en mantenimiento»).
4. Reemplaza los archivos de `C:\SaludView` con los del paquete nuevo, **sin borrar** `.env` ni `storage\`.
5. `php artisan migrate --force` y `php artisan optimize` (las migraciones también agregan los roles nuevos, como `farmacia`).
6. `php artisan up` y `php artisan salud:verificar`.

---

## 9. Problemas frecuentes

| Síntoma | Causa probable | Qué hacer |
|---|---|---|
| Ninguna PC entra al sistema | Apache o MySQL detenidos | XAMPP Control Panel: iniciarlos; comprobar que estén como servicio (Svc). |
| «Tareas programadas: falla» | La tarea de Windows no corre | Revisar la tarea en el Programador de tareas (historial); repetir la sección 4. |
| Todos los QR salen inválidos | Distribución de teclado del lector | Sección 5.3. |
| La TV no habla | El navegador bloqueó el sonido | Pulsar «Activar sonido» o usar `--autoplay-policy=no-user-gesture-required`. |
| Cambié el `.env` y no pasa nada | Configuración en caché | `php artisan optimize`. |
| «Sincronización: revisar» | Sin internet o central caído | El centro sigue atendiendo; se pone al día solo al volver la conexión. |
| Error 500 | Ver `C:\SaludView\storage\logs\laravel.log` | Los errores de base de datos se anotan sin valores (sin datos de pacientes); enviarlo al soporte de Salud View. |

Soporte: anota la salida de `php artisan salud:verificar` antes de llamar.
