# QRDI — Módulo de Login en Java (Spring Boot)

Migración del módulo de ingreso de `qrdi.php` (Laravel) a Spring Boot.
**Solo se migró el login** (con manejo de roles). El registro de usuarios y el
resto de módulos (ambientes, usuarios, soportes, dashboards) siguen en Laravel.

## Qué se migró

| Laravel (qrdi.php) | Java (qrdi.java) |
|---|---|
| `routes/web.php` (rutas de ingreso) | `controllers/LoginController.java` |
| `app/Http/Controllers/IngresoController.php` | `controllers/LoginController.java` |
| `app/Models/IngresoModel.php` | `models/LoginModel.java` |
| `resources/views/ingreso.blade.php` | `resources/templates/ingreso.html` (Thymeleaf) |
| `public/css/ingreso_style.css`, `marca_de_agua.css` | `resources/static/css/` |
| `public/js/login/login.js`, `common/loading.js`, `common/password.js` | `resources/static/js/` |
| `public/img/QRDI.jpg` | `resources/static/img/` |
| Sesión en tabla `sessions` + cookie cifrada | `security/LaravelSessionBridge.java` + `security/LaravelCookieCipher.java` |

### Rutas que atiende Java

- `GET /` — página de ingreso.
- `POST /inicio_sesion` — valida correo/contraseña (BCrypt, igual que `Hash::check`).
- `POST /inicio_sesion/rol` — selección de rol cuando el usuario tiene varios.
- `POST /cerrar-sesion` — cierra la sesión de Java **y** la de Laravel.
- `POST /recuperar_contrasena` — solicita el código por correo.
- `POST /recuperar_contrasena/verificar` — verifica el código.
- `POST /recuperar_contrasena/cambiar` — cambia la contraseña.

El contrato JSON de las respuestas (`success`, `message`, `role`,
`requiresRoleSelection`, `roles` con `Rol_ID`/`Rol_name`) es idéntico al de
Laravel, por eso `login.js` funciona igual.

## Escaneo de ambientes

La página `/ambiente` se renderiza en Laravel y conserva su permiso de
instructor. La consulta del QR se procesa en Java: Laravel reenvía la petición
y la cookie de sesión `JSESSIONID`, por lo que ambos servicios deben estar
activos y el usuario debe iniciar sesión mediante Java. La consulta también
comprueba que el ambiente esté asignado al instructor.

Laravel se conecta a Java en `http://127.0.0.1:8080` por defecto. Si Java
está en otro servidor, configura `QRDI_JAVA_URL` en el `.env` de Laravel con
una dirección accesible desde ese servidor. El navegador debe acceder a Java
y Laravel mediante el mismo nombre de host para que la cookie de Java llegue
a Laravel. La redirección desde Java usa `http://localhost:8000/ambiente`,
por lo que apunta al propio equipo del navegador y no al servidor remoto.
Aplica la configuración de `apache-proxy.conf` y reinicia Apache tras cambiarla.

## Consulta de tablas

El administrador selecciona una tabla, una columna y un valor para buscar.
Los resultados muestran todas las columnas permitidas de cada registro encontrado,
con un máximo de 100 registros. Las contraseñas y los códigos y tokens de
recuperación no se muestran. La consulta de resultados se ejecuta desde Java
sin requerir cambios en el procedimiento almacenado existente.

## Recuperación de contraseña

Los tres modales se comunican mediante `fetch` con `CorreosController`: cada
respuesta es texto y se muestra en el modal correspondiente. El controlador
usa `CorreosModel` para consultar los procedimientos, enviar el correo con el
nombre del usuario y guardar la nueva contraseña con BCrypt. La respuesta a una
solicitud es la misma si el correo no existe.

El código vence a los cinco minutos; después de cinco intentos incorrectos la
solicitud queda invalidada. El token de autorización permanece en la sesión
Java y se consume al cambiar la contraseña. Una nueva solicitud invalida las
anteriores. La contraseña debe tener entre 8 y 12 caracteres, con mayúscula,
minúscula, número y símbolo, para que también sea aceptada por el login actual.

### Preparación de la base existente

Los scripts SQL están en [`../sql/`](../sql/README.md). Antes de usar el flujo,
haz una copia de seguridad y ejecuta `sql/actualizar.sql` sobre la base existente
(o `sql/instalar.sql` sobre una base vacía). La migración
`03_migraciones/001_recuperacion_columnas.sql` agrega las columnas faltantes
`Authorization_Token` e `Intentos`, y los procedimientos del flujo están en
`02_procedimientos/recuperacion_contrasena/`.

Configura las variables de entorno `QRDI_MAIL_USERNAME` y `QRDI_MAIL_PASSWORD`
en el proceso de Java. El envío usa Gmail con TLS y requiere una contraseña de
aplicación válida. No guardes estas credenciales en el repositorio. Si usas
Apache, actualiza su configuración con `apache-proxy.conf` y reinícialo para
que las tres rutas de recuperación lleguen a Java.

El límite de intentos se aplica por código, pero no hay todavía un límite de
solicitudes de correo por dirección o por IP; configura uno en el proxy antes
de exponer el servicio públicamente.

## Parametrización de la base de datos — UN SOLO LUGAR

**Los valores de BD y el APP_KEY se reemplazan únicamente en `qrdi.php/.env`.**

Java lee automáticamente ese archivo al arrancar (clase
`config/LaravelEnvEnvironmentPostProcessor.java`) y toma de ahí:
`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `APP_KEY`,
`APP_NAME` (para el nombre de la cookie), `SESSION_LIFETIME`,
`APP_URL` (URL base de Laravel para el puente de sesión) y `QRDI_BRIDGE_TOKEN`.

**NO edites `application.properties` para la BD ni el APP_KEY.** Si necesitas
apuntar a otro `.env`, define la variable de entorno `QRDI_LARAVEL_ENV_FILE`.

### Puente de sesión Java -> Laravel: requisitos en `qrdi.php/.env`

Para que Laravel reconozca la sesión tras el login (si no, redirige de
vuelta al login), el `.env` de Laravel debe tener:

- `APP_URL=http://localhost:8000` — la URL real donde corre Laravel. Java la
  usa para llamar al endpoint interno `/_puente/sesion`.
- `QRDI_BRIDGE_TOKEN=<token aleatorio>` — token compartido que solo Java
  conoce; sin él, Laravel rechaza la creación de sesión con 403.

## Puesta en marcha

1. **Base de datos**: edita `qrdi.php/.env` (sección marcada
   "PARAMETRIZACIÓN DE BASE DE DATOS"). Ambos servidores la leen. Si
   `SESSION_DRIVER=database`, crea la tabla de sesiones de Laravel ejecutando
   únicamente su migración:

   ```powershell
   cd C:\xampp\htdocs\qrdi\qrdi.php
   C:\xampp\php\php.exe artisan migrate --path=database\migrations\2026_09_07_000000_create_sessions_table.php
   ```

2. **Ejecutar Java** (puerto 8080):

   ```powershell
   cd C:\xampp\htdocs\qrdi\qrdi.java
   .\mvnw.cmd spring-boot:run
   ```

3. **Apache**: en cada equipo deben estar habilitados `mod_proxy` y
   `mod_proxy_http`, incluido `apache-proxy.conf` en `httpd.conf` y configurado
   un VirtualHost de Laravel en el puerto 8000, con `DocumentRoot` en
   `qrdi.php/public`. Consulta los pasos de `apache-proxy.conf` y reinicia
   Apache después de cambiar su configuración.

### Error: «No fue posible conectar con el servidor principal»

Este mensaje aparece cuando Java no consigue crear la sesión en Laravel. Puede
deberse a que Laravel no está accesible, al token del puente o a la cookie de
sesión; no indica necesariamente un fallo de la base de datos.

1. En el equipo donde se ejecuta Java, comprueba que Laravel esté activo en el
   puerto 8000 y que la dirección corresponda a su ubicación. En
   `qrdi.php/.env`, configura:

   ```dotenv
   APP_URL=http://127.0.0.1:8000
   QRDI_BRIDGE_TOKEN=<token-aleatorio-largo>
   ```

   Usa un token aleatorio y mantenlo privado. Si Laravel está en otro equipo,
   sustituye `127.0.0.1` por la IP o el nombre accesible de ese equipo. Java
   lee estos valores al arrancar; si Java y Laravel usan archivos `.env`
   distintos, ambos deben tener el mismo `QRDI_BRIDGE_TOKEN`. Si Java no
   encuentra el archivo, define `QRDI_LARAVEL_ENV_FILE` con su ruta absoluta.
2. Desde el equipo de Java, comprueba la conexión al puerto de Laravel:

   ```powershell
   Test-NetConnection 127.0.0.1 -Port 8000
   ```

   Si Laravel está en otro equipo, usa su IP en lugar de `127.0.0.1`.
   `TcpTestSucceeded` debe ser `True`; si no lo es, revisa Apache, el puerto,
   la red y el firewall. Una conexión exitosa no garantiza que el puente o el
   token estén bien configurados.
3. Reinicia Java después de cambiar el `.env`. Si Laravel tiene configuración
   en caché, elimínala desde `qrdi.php` con
   `C:\xampp\php\php.exe artisan config:clear`. Revisa la consola de Java para
   conocer el error concreto: un HTTP 403 puede indicar un token incorrecto;
   también se registra si falta la cookie de sesión.

Si otro equipo accede solo desde el navegador, debe usar la IP o el nombre del
servidor, no `localhost`. El navegador también debe poder acceder al puerto
8000, ya que el login redirige allí para mostrar los dashboards.

## Mapa de URLs (cómo quedaron las rutas)

| URL | Servidor | Qué es |
|---|---|---|
| `http://localhost/` | **Java** (vía Apache :80) | **Login** (página de ingreso) |
| `http://localhost/inicio_sesion` | Java | POST login |
| `http://localhost/inicio_sesion/rol` | Java | POST selección de rol |
| `http://localhost/cerrar-sesion` | Java | POST logout |
| `http://localhost/inventario` | Java (vía Apache :80) | Gestión de inventario (requiere sesión de administrador) |
| `http://localhost/inventario/api/…` | Java (vía Apache :80) | API del módulo de inventario |
| `http://localhost/css/…`, `/js/…`, `/img/…` | Java | Estáticos del login |
| `http://localhost:8000/` | Laravel | redirige al login de Java |
| `http://localhost:8000/admin_dashboard` | **Laravel** | Dashboard admin (requiere sesión) |
| `http://localhost:8000/instructor` | Laravel | Panel instructor (requiere sesión) |
| `http://localhost:8000/soporte` | Laravel | Soporte |
| `http://localhost:8000/preguntas` | Laravel | Preguntas frecuentes |
| `http://localhost:8080/` | Java (directo) | Login sin pasar por Apache |

**Importante:** Laravel corre en su propio VirtualHost en el puerto **8000**
con `DocumentRoot` en `qrdi.php/public`, así que sus rutas quedan en la raíz
(`/admin_dashboard`, no `/qrdi/qrdi.php/public/admin_dashboard`). El login de
Java redirige a los dashboards de Laravel en el puerto 8000.

4. **Verificar el puente de sesión** (opcional): tras iniciar sesión, copia el
   valor de la cookie `laravel-session` del navegador y ejecuta:

   ```powershell
   C:\xampp\php\php.exe verify-cookie.php "base64:TU_APP_KEY" "VALOR_COOKIE"
   ```

## Notas de fidelidad de la migración

- Si la tabla `USERS` está vacía, se crea el administrador por defecto
  (Bryan Pardo / `brayitanpardos2076@gmail.com` / `@Bryan2076`, rol
  Administrador), igual que hacía `IngresoModel.php`.
- El usuario sembrado en el antiguo `SCRIPT BD_QRDI.sql` (hoy en
  `sql/obsoleto/`, ya no se usa) (`admin@gmail.com`) tenía la
  contraseña en texto plano y `User_Estate = 'A'` (0 = inactivo), por lo que
  **no puede iniciar sesión** — igual que en PHP.
- El banner de cookies se migró como elemento de UI sin lógica de backend.
- El código PHP del login no se modificó ni se eliminó; Apache simplemente
  desvía esas rutas a Java.
