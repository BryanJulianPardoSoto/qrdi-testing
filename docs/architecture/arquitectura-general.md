# QRDI — Arquitectura general

Documento de arquitectura (modelo C4, nivel **Contenedores** con sus componentes principales) construido **solo a partir del código** de `qrdi.php` y `qrdi.java`. Revisado el 2026-11-27.

| Archivo | Contenido |
|---|---|
| [`arquitectura-general.svg`](arquitectura-general.svg) | Diagrama visual curado (versión recomendada para leer y presentar). |
| [`arquitectura-general.mmd`](arquitectura-general.mmd) | Mismo modelo en Mermaid, editable. Validado con Mermaid 10.9.1; su auto-layout es más denso que el SVG. |
| `arquitectura-general.md` | Esta explicación. |

![Arquitectura general de QRDI](arquitectura-general.svg)

---

## 1. Visión general

QRDI está compuesto por **dos aplicaciones web que comparten una misma base MySQL** y una misma configuración (`qrdi.php/.env`):

| Contenedor | Tecnología | Puerto | Responsabilidad |
|---|---|---|---|
| `qrdi.php` | Laravel 12, Blade, Query Builder | 8000 | Dashboards, usuarios, CRUD de ambientes, soportes, páginas públicas y autorización por rol. |
| `qrdi.java` | Spring Boot (Spring MVC), Thymeleaf, JDBC | 8080 | Inicio de sesión, recuperación de contraseña, asignación de ambientes, inventario, consulta de tablas/reportes y visor de errores. |
| MySQL | MySQL, base `qrdi` | 3306 | Tablas y procedimientos almacenados (`sql/01_esquema`, `sql/02_procedimientos`). |
| Gmail SMTP | Servicio externo | 587 | Envío del código de recuperación de contraseña. |

Puertos: Java declara `server.port=8080` (`application.properties`); Laravel en 8000 se deduce de `qrdi.laravel.url` (`…:${QRDI_LARAVEL_PORT:8000}`) y de `static/js/login/login.js`, que redirige a `:8000`.

---

## 2. Capa de presentación

**Usuario.** Roles definidos en `sql/01_esquema/03_datos_iniciales.sql` y usados en `config/permisos.php`:
`1 Administrador`, `2 Coordinación Admin`, `3 Coordinador`, `4 Recepción`, `5 Instructor`.

**Navegador.** Renderiza vistas Blade (Laravel) y Thymeleaf (Java) y llama endpoints JSON con `fetch()`. Mantiene dos cookies:

- `laravel-session` — sesión de Laravel (`user_id`, `user_role`).
- `JSESSIONID` — `HttpSession` de Spring (`user_id`, `user_role`, `pending_user_id`).

Ambas se emiten para `localhost`; los navegadores no separan cookies por puerto, por eso el navegador envía `JSESSIONID` también a Laravel (:8000). Laravel la excluye del cifrado (`encryptCookies(except: ['JSESSIONID'])` en `bootstrap/app.php`) para poder reenviarla a Java.

---

## 3. Contenedor Laravel (`qrdi.php`)

### Middleware de autenticación y autorización
- `VerificarSesionn`: si no existe `session('user_id')` redirige a `/` (que a su vez redirige al login de Java).
- `VerificarPermiso` (alias `permiso`): compara `session('user_role')` con la lista de `config/permisos.php`; responde 403 (JSON o página).
- La directiva Blade `@puede` (en `AppServiceProvider`) usa la misma tabla de permisos para mostrar u ocultar opciones del menú.

### Módulos

| Módulo | Rutas principales | Controlador → Modelo | Vistas Blade | Datos |
|---|---|---|---|---|
| Dashboard | `/admin_dashboard` (1-4), `/instructor` (5) | closures + `AppServiceProvider` (view composer) | `dashboard_admin`, `dashboard_instructor` | `USERS`, `ROLES` |
| Gestión de usuarios | `/usuarios`, `/usuarios/consultar`, `/registrar_usuarios`, `/editar_usuarios`, `/eliminar_usuarios` | `UsuariosController` → `UsuariosModel` | `usuarios` | `USERS`, `USER_ROLES` |
| Gestión de ambientes | `/ambientes`, `/ambientes/consultar`, `/ambientes_registrar`, `/ambientes/editar`, `/ambientes/eliminar`, `/inventario/registrar` | `AmbientesController` → `AmbientesModel`; `InventarioController` → `InventarioModel` | `ambientes_admin` | `CLASSROOMS`, `QRCODE`; `CALL PRODUCTS_CONSULTAR`, `CALL INVENTORY_REGISTRAR` |
| Asignación de ambientes (proxy) | `/ambiente`, `/ambiente/consultar-qr`, `/ambiente/asignar`, `/ambiente/mi-asignacion`, `/ambiente/terminar`, `/ambientes_asignados/*` | `AmbientesController::*_java` → **HTTP a Java** | `ambiente`, `ambientes_asignados` | (los datos los resuelve Java) |
| Soportes | `/soportes`, `/soportes/{id}/estado`, `DELETE /soportes/{id}`, `/respuesta_soporte` | `SoporteController` → `SoporteModel` | `soportes_admin`, `respuesta_soporte` | `SUPPORT`, `USERS` |
| Páginas públicas | `/soporte`, `/preguntas`, `POST /crear_soporte` (throttle 10/min) | `SoporteController` | `soporte`, `preguntas` | `SUPPORT` |
| Sesión | `POST /cerrar-sesion`, `POST /_puente/sesion`, `POST /_puente/cerrar` | `IngresoController` | — | sesión Laravel |
| Redirecciones a Java | `/` → `:8080/`, `/consulta-tablas` → `:8080/consultaTablas`, `/inventario` → `:8080/inventario` | closures en `routes/web.php` | — | — |

**Acceso a datos:** Query Builder (`DB::table`) en casi todos los modelos; solo `InventarioModel.php` invoca procedimientos (`DB::select('CALL PRODUCTS_CONSULTAR()')`, `DB::statement('CALL INVENTORY_REGISTRAR(...)')`).

**Errores:** `App\Support\RegistroErrores` escribe en `storage/logs/errores.log`.

---

## 4. Contenedor Spring Boot (`qrdi.java`)

### Control de acceso
No hay Spring Security; cada controlador valida la `HttpSession`:
- `InventarioBaseController` (heredado por `InventarioController` y `ProductosController`), `ConsultaTablasController` y `AsignacionAmbienteController` (y `AmbientesController`, que exige `user_id`) responden **401** sin `user_id` y **403** si `user_role` no está permitido.
- `LogErroresController` **no** valida sesión.

### Módulos

| Módulo | Endpoints | Controlador → Modelo | Vista Thymeleaf | Procedimientos / SQL |
|---|---|---|---|---|
| Autenticación | `GET /`, `POST /inicio_sesion`, `POST /inicio_sesion/rol`, `POST /cerrar-sesion` | `LoginController` → `LoginModel` (+ `LaravelSessionBridge`) | `ingreso.html` | `VALIDACION_USUARIOS`, `CONSULTAR_ROL`, `SELECCION_ROL`, `REVISION_USUARIOS`, `AGREGAR_ADMIN` |
| Recuperar contraseña | `POST /recuperar_contrasena`, `/verificar`, `/cambiar` | `CorreosController` → `CorreosModel` | (modal en `ingreso.html`) | `RECOVER_PASSWORD_SEARCH_USER`, `INSERTAR_TOKEN`, `VERIFICAR_CODIGO`, `ACTUALIZAR_CONTRASENA` + SMTP |
| Asignación de ambientes | `GET /ambiente/consultar-qr`, `POST /ambiente/asignar`, `GET /ambiente/mi-asignacion`, `POST /ambiente/terminar`, `GET /ambiente/asignaciones`, `POST /ambiente/asignaciones/aceptar` | `AmbientesController`, `AsignacionAmbienteController` → `AmbientesModel`, `AsignarAmbienteModel` | — (JSON consumido por Laravel) | `AMBIENTE_*`, `ASIGNACION_*` |
| Inventario | `GET /inventario`, `/inventario/api/*`, `/inventario/api/productos/*` | `InventarioController`, `ProductosController` → `InventarioModel`, `ProductosModel` | `inventario.html` | `INVENTORY_*`, `PRODUCTS_*` |
| Consulta de tablas y reportes | `GET /consultaTablas`, `/consultaTablas/api/tablas`, `/columnas`, `/consultar` | `ConsultaTablasController` → `ConsultaTablasModel` | `consultaTablasGeneral.html` (+ `reportes.js`: exporta a Excel en el navegador con XLSX) | `SHOW COLUMNS` + `SELECT` dinámico, limitado a `ROLES, USERS, CLASSROOMS, PRODUCTS, INVENTORIES, SUPPORT` y ocultando `User_Password`, `Recover_Code`, `Authorization_Token` |
| Visor de errores | `GET /logerrores`, `/logerrores/api` | `LogErroresController` | `logErrores.html` | Lee `logs/errores.log` (Java) y `../qrdi.php/storage/logs/errores.log` (Laravel) |
| Configuración | — | `LaravelEnvEnvironmentPostProcessor` | — | Al arrancar lee `qrdi.php/.env` (BD, `APP_KEY`, token del puente) |

**Acceso a datos:** JDBC directo (`DriverManager.getConnection`) con `CALL` a procedimientos almacenados; excepción: la consulta de tablas y `InventarioModel` (lista de `CLASSROOMS`) usan SQL directo.

---

## 5. Comunicaciones (todas respaldadas por código)

### 5.1 Inicio de sesión (Java → Laravel)
1. Navegador → **Java** `GET /` y `POST /inicio_sesion` (`LoginController`). Si el usuario tiene varios roles, `POST /inicio_sesion/rol`.
2. Java valida con procedimientos y guarda `user_id`/`user_role` en `HttpSession`.
3. `LaravelSessionBridge` → **Laravel** `POST /_puente/sesion` con cabecera `X-QRDI-TOKEN` (`QRDI_BRIDGE_TOKEN`). Laravel (`IngresoController::puenteCrearSesion`) crea su sesión y devuelve `Set-Cookie: laravel-session`.
4. Java reenvía esa cookie al navegador y responde JSON con el rol; `login.js` redirige a `:8000/admin_dashboard` (roles 1-4) o `:8000/instructor` (rol 5).
5. A partir de aquí el navegador usa Laravel con la cookie `laravel-session`.

### 5.2 Cierre de sesión
- Desde vistas **Thymeleaf** (`inventario.html`, `consultaTablasGeneral.html`) → Java `POST /cerrar-sesion` → `LaravelSessionBridge` llama `POST /_puente/cerrar` → se cierran **ambas** sesiones.
- Desde vistas **Blade** → Laravel `POST /cerrar-sesion` → solo invalida la sesión de **Laravel** y redirige a `/` (→ Java). La `HttpSession` de Java no se invalida desde aquí.

### 5.3 Asignación de ambientes (Laravel → Java, servidor a servidor)
`AmbientesController::solicitarAmbienteJava` usa el `Http` facade de Laravel hacia `services.qrdi.java_url` (o `http://127.0.0.1:8080`), reenviando la cookie `JSESSIONID` del navegador, con `timeout(10)` y sin seguir redirecciones. Devuelve al navegador el JSON de Java tal cual (o 401/502 si falla).

### 5.4 Redirecciones Laravel → Java (vía navegador)
`/`, `/consulta-tablas` y `/inventario` responden **302** a `:8080`. No hay llamada servidor a servidor; el navegador sigue la redirección y Java usa su propia `HttpSession`.

### 5.5 Persistencia
- Laravel → MySQL: Query Builder y 2 procedimientos.
- Java → MySQL: JDBC con procedimientos; SQL dinámico solo en consulta de tablas.
- Java → Gmail SMTP: `CorreosModel` (`smtp.gmail.com:587`, STARTTLS) con `jakarta.mail`.

### 5.6 Archivos compartidos (no HTTP)
- Java lee `qrdi.php/.env` al arrancar.
- `/logerrores` lee el log de Laravel por ruta relativa `../qrdi.php/storage/logs/errores.log`.

---

## 6. Base de datos MySQL

**Tablas** (de `sql/01_esquema`): `USERS`, `ROLES`, `USER_ROLES`, `CLASSROOMS`, `QRCODE`, `INSTRUCTOR_CLASSROOM_ASSIGNMENTS`, `PRODUCTS`, `INVENTORIES`, `SUPPORT`, `RECOVER_PASSWORD`, `FREQUENT_QUESTION`, `REPORTS`.

**Procedimientos invocados desde el código** (todos definidos en `sql/02_procedimientos`):

| Grupo | Procedimientos | Invocado por |
|---|---|---|
| Login | `VALIDACION_USUARIOS`, `CONSULTAR_ROL`, `SELECCION_ROL`, `REVISION_USUARIOS`, `AGREGAR_ADMIN` | `LoginModel.java` |
| Recuperación | `RECOVER_PASSWORD_SEARCH_USER`, `INSERTAR_TOKEN`, `VERIFICAR_CODIGO`, `ACTUALIZAR_CONTRASENA` | `CorreosModel.java` |
| Ambientes | `AMBIENTE_CONSULTAR_QR`, `AMBIENTE_TIENE_ASIGNACION`, `AMBIENTE_CONSULTAR_INVENTARIO` | `AmbientesModel.java` |
| Asignación | `ASIGNACION_REGISTRAR`, `ASIGNACION_CONSULTAR_ACTIVA`, `ASIGNACION_TERMINAR`, `ASIGNACION_LISTAR`, `ASIGNACION_ACEPTAR_ENTREGA` | `AsignarAmbienteModel.java` |
| Inventario | `INVENTORY_CONSULTAR`, `INVENTORY_CONSULTAR_ESPE`, `INVENTORY_CONSULTAR_AMBIENTE`, `INVENTORY_CONSULTAR_PRODUCTO`, `INVENTORY_ACTUALIZAR`, `INVENTORY_ELIMINAR` | `InventarioModel.java` |
| Inventario (Laravel) | `INVENTORY_REGISTRAR` | `InventarioModel.php` |
| Productos | `PRODUCTS_CONSULTAR`, `PRODUCTS_REGISTRAR`, `PRODUCTS_ACTUALIZAR` | `ProductosModel.java` (y `PRODUCTS_CONSULTAR` también `InventarioModel.php`) |

---

## 7. Validación realizada

- **Mermaid:** el archivo `.mmd` se parseó y renderizó correctamente con Mermaid 10.9.1 (navegador headless). Además se comprobó que toda arista apunta a un nodo definido y que todo nodo tiene clase de color.
- **SVG:** XML válido; renderizado y revisado visualmente.
- **Componentes:** cada controlador, modelo, vista, ruta, tabla y procedimiento del diagrama se localizó en el código (`routes/web.php`, `app/`, `config/permisos.php`, `qrdi.java/src/main/java/qrdi/java/**`, `templates/`, `application.properties`, `sql/`).
- **Conexiones:** cada flecha corresponde a una llamada concreta (`Http::`, `HttpClient`, `redirect()->away`, `fetch`, `DB::`, `CallableStatement`, `Transport.send`) o a una lectura de archivo.
- No se modificó ningún archivo de las aplicaciones.

## 8. Pendiente de verificación y observaciones

| Tema | Estado |
|---|---|
| **Apache :80 → Java :8080.** El comentario de `routes/web.php` dice que Apache desvía la raíz a Java, pero no hay configuración de Apache en el repositorio y el código usa URLs absolutas a `localhost:8080`. | Pendiente de verificación (representado con borde punteado rojo). |
| **Puerto de Laravel 8000.** Deducido de `application.properties` y `login.js`; no hay configuración explícita de servidor en `qrdi.php`. | Inferido. |
| **Envío de `JSESSIONID` a Laravel.** Depende de que ambas apps se sirvan bajo el mismo host (`localhost`). En otro despliegue (hosts distintos) el proxy de asignación fallaría con 401. | Inferido del comportamiento estándar de cookies. |
| **Cierre de sesión desde Blade** no invalida la sesión de Java. | Observación (comportamiento actual del código). |
| **`/logerrores` sin control de sesión.** Cualquiera que llegue a `:8080/logerrores` ve los errores técnicos. | Observación de seguridad. |
| **Código sin uso:** `IngresoModel.php` e `ingreso.blade.php` (rutas de login antiguas comentadas), `ejemploController.java` (sin `@Controller`), `templates/eje.html`, procedimientos `CONSULTA_TABLAS_DINAMICA` e `INSERTAR_ADMINISTRADOR`, tablas `FREQUENT_QUESTION` y `REPORTS`. | No representados como componentes activos. |
| **"Módulo de reportes".** No existe un módulo separado: los reportes son la exportación a Excel de `reportes.js` dentro de *Consulta de tablas*. La tabla `REPORTS` no se usa. | Representado dentro de *Consulta de tablas y reportes*. |
