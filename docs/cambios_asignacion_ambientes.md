# Cambios: asignación y entrega de ambientes

> Fecha: 2026-11-23 · Alcance: módulo de asignación de ambientes (instructor y recepción).
> Basado en el análisis [analisis_asignacion_ambientes.md](analisis_asignacion_ambientes.md), con este alcance acordado:
> **sin** comparación de inventario, **sin** rechazo de entregas y **sin** reportes de novedades.

## Resumen

| Quién | Qué puede hacer ahora |
|---|---|
| **Instructor** | Escanea el QR y ve una **modal con los datos del ambiente y su inventario**, con el botón **Aceptar asignación**. La vista tiene dos pestañas: **Escanear QR** y **Mi ambiente**. En "Mi ambiente" ve su ambiente y el botón **Terminar clase y entregar ambiente**, con una observación opcional (máximo 500 caracteres). |
| **Recepción** (y Administrador) | Nuevo botón **Ambientes asignados** en el panel izquierdo. La vista muestra las **entregas pendientes de visto bueno**, con la observación del instructor, y los **ambientes en clase**. Con **Dar visto bueno** el ambiente queda libre. |

## Flujo

```mermaid
stateDiagram-v2
    direction LR
    [*] --> assigned: Instructor escanea y acepta (ASIGNACION_REGISTRAR)
    assigned --> return_pending: Instructor termina la clase (ASIGNACION_TERMINAR)
    return_pending --> completed: Recepción da visto bueno (ASIGNACION_ACEPTAR_ENTREGA)
    completed --> [*]: Is_Active = 0, ambiente libre
```

Reglas:

- Mientras la asignación esté en `assigned` o `return_pending`, el instructor **no puede escanear otro ambiente** y ningún otro instructor puede tomar ese ambiente.
- La asignación se registra a partir del **código QR** y no del ID del ambiente. Así nadie puede asignarse un ambiente sin haber escaneado su código.
- Cada uso de un ambiente queda en **una fila nueva** de la tabla, lo que conserva el historial.

```mermaid
sequenceDiagram
    autonumber
    actor I as Instructor
    participant L as Laravel
    participant J as Java
    participant DB as MySQL
    actor R as Recepción

    I->>L: Abre /ambiente
    L->>J: GET /ambiente/mi-asignacion
    J->>DB: ASIGNACION_CONSULTAR_ACTIVA
    Note over I: Sin ambiente: se enciende la cámara
    I->>L: Escanea QR (GET /ambiente/consultar-qr)
    L->>J: Ambiente + inventario
    J-->>I: Modal con datos e inventario
    I->>L: Aceptar asignación (POST /ambiente/asignar, qr)
    L->>J: ASIGNACION_REGISTRAR
    J-->>I: Pestaña Mi ambiente (assigned)
    I->>L: Terminar clase + observación (POST /ambiente/terminar)
    L->>J: ASIGNACION_TERMINAR
    J-->>I: Entrega pendiente (return_pending)
    R->>L: Abre /ambientes_asignados
    L->>J: GET /ambiente/asignaciones (ASIGNACION_LISTAR)
    R->>L: Dar visto bueno (POST /ambientes_asignados/aceptar)
    L->>J: ASIGNACION_ACEPTAR_ENTREGA
    J-->>R: Ambiente libre (completed)
```

## Base de datos

### Cambios en `INSTRUCTOR_CLASSROOM_ASSIGNMENTS`

Migración: [sql/03_migraciones/004_asignaciones_entrega.sql](../sql/03_migraciones/004_asignaciones_entrega.sql). Es idempotente y compatible con MySQL 8.
La definición para instalaciones nuevas también se actualizó en [sql/01_esquema/02_tablas.sql](../sql/01_esquema/02_tablas.sql).

| Cambio | Detalle |
|---|---|
| Se quita `UNIQUE unique_instructor_classroom` | Permite guardar una fila por cada uso del ambiente (historial). |
| `Assignment_Status` | Agrega el valor `return_pending`: `pending`, `assigned`, `return_pending`, `completed`. |
| `Return_Requested_At DATETIME NULL` | Fecha en que el instructor terminó la clase. |
| `Return_Observation VARCHAR(500) NULL` | Observación del instructor para recepción. |
| `Completed_At DATETIME NULL` | Fecha del visto bueno. |
| `Received_By_User_ID SMALLINT UNSIGNED NULL` | Usuario de recepción que dio el visto bueno (FK a `USERS`). |

### Procedimientos nuevos

Carpeta [sql/02_procedimientos/asignacion_ambientes/](../sql/02_procedimientos/asignacion_ambientes/). Cada archivo explica sus parámetros y lo que devuelve.

| Procedimiento | Parámetros | Devuelve |
|---|---|---|
| `ASIGNACION_REGISTRAR` | `p_user_id`, `p_qr` | `resultado`: `asignado`, `ya_asignado`, `ambiente_ocupado`, `ambiente_no_disponible` o `usuario_no_encontrado`. Todo ocurre en una transacción con `FOR UPDATE`. |
| `ASIGNACION_CONSULTAR_ACTIVA` | `p_user_id` | La asignación sin entregar del instructor, con los datos del ambiente, o vacío si no tiene. |
| `ASIGNACION_TERMINAR` | `p_user_id`, `p_observacion` | `resultado`: 1 si pasó a `return_pending`, 0 si no tenía un ambiente en clase. |
| `ASIGNACION_LISTAR` | — | Asignaciones `assigned` y `return_pending`, con el instructor y el ambiente. Las pendientes aparecen primero. |
| `ASIGNACION_ACEPTAR_ENTREGA` | `p_assignment_id`, `p_recepcion_user_id` | `resultado`: 1 si pasó a `completed`, 0 si no estaba pendiente. |

Las fechas salen ya formateadas (`DATE_FORMAT … '%Y-%m-%d %H:%i'`) para mostrarlas tal cual.

### Cómo aplicarlo

**Base existente.** Haz una copia de seguridad y luego, desde la carpeta `sql/`, ejecuta:

```bat
"C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe" -u root -p < actualizar.sql
```

`actualizar.sql` ya incluye la migración 004, y `_todos.sql` ya incluye los 5 procedimientos.
En Workbench, ejecuta `004_asignaciones_entrega.sql` y luego los 5 archivos de `asignacion_ambientes/` con la base `qrdi` seleccionada.

**Base nueva.** `instalar.sql`.

## Endpoints

Todos los implementa Java. Laravel valida los datos y reenvía la petición con la cookie `JSESSIONID`, igual que las rutas existentes.

| Laravel | Java | Permiso / rol | Uso |
|---|---|---|---|
| `GET /ambiente/consultar-qr` | `GET /ambiente/consultar-qr` | `ambientes.escanear` (5) | Sin cambios de ruta. El mensaje de conflicto ahora menciona la entrega. |
| `POST /ambiente/asignar` | `POST /ambiente/asignar` | `ambientes.escanear` (5) | **Cambió:** recibe `qr` en lugar de `classroomId`. |
| `GET /ambiente/mi-asignacion` | `GET /ambiente/mi-asignacion` | `ambientes.escanear` (5) | **Nuevo.** `data` es `null` o la asignación activa. |
| `POST /ambiente/terminar` | `POST /ambiente/terminar` | `ambientes.escanear` (5) | **Nuevo.** `observacion` opcional, máximo 500 caracteres. |
| `GET /ambientes_asignados` | — | `ambientes.asignados` (1, 4) | **Nuevo.** Vista de recepción. |
| `GET /ambientes_asignados/consultar` | `GET /ambiente/asignaciones` | `ambientes.asignados` (1, 4) | **Nuevo.** Lista para recepción. |
| `POST /ambientes_asignados/aceptar` | `POST /ambiente/asignaciones/aceptar` | `ambientes.asignados` (1, 4) | **Nuevo.** `assignmentId`. |

Java también valida el rol en los endpoints de recepción (`validarRecepcion`: roles 1 y 4).

## Archivos

### Nuevos

| Archivo | Contenido |
|---|---|
| `sql/03_migraciones/004_asignaciones_entrega.sql` | Cambios de la tabla de asignaciones. |
| `sql/02_procedimientos/asignacion_ambientes/*.sql` | Los 5 procedimientos. |
| `qrdi.php/resources/views/ambientes_asignados.blade.php` | Vista de recepción. Usa la misma estructura y estilos que `soportes_admin`. |
| `qrdi.php/public/js/ambientes/mi_ambiente.js` | Pestaña "Mi ambiente" y modal para terminar la clase. |
| `qrdi.php/public/js/ambientes/asignados.js` | Tablas de recepción y visto bueno. Mismo estilo que `soporte/admin.js`. |
| `qrdi.java/src/test/java/qrdi/java/models/AsignarAmbienteModelTest.java` | Tests del modelo nuevo. |

### Modificados

| Archivo | Cambio |
|---|---|
| `qrdi.java/.../models/AsignarAmbienteModel.java` | Antes estaba vacío. Ahora tiene 5 métodos, uno por procedimiento, con `CallableStatement` igual que `InventarioModel`. |
| `qrdi.java/.../models/AmbientesModel.java` | Se quita `asignarAmbienteAlInstructor`, que usaba SQL directo y ahora reemplaza `ASIGNACION_REGISTRAR`. `tieneAmbienteAsignado` también cuenta `return_pending`. |
| `qrdi.java/.../controllers/AmbientesController.java` | `asignar` recibe `qr`. Nuevos `mi-asignacion`, `terminar`, `asignaciones` y `asignaciones/aceptar`, más `validarRecepcion`. |
| `qrdi.php/app/Http/Controllers/AmbientesController.php` | 4 métodos nuevos que reenvían a Java. `asignar_ambiente_java` valida `qr`. |
| `qrdi.php/routes/web.php` | Rutas nuevas (ver tabla de endpoints). |
| `qrdi.php/config/permisos.php` | `'ambientes.asignados' => [1, 4]`. |
| `qrdi.php/resources/views/ambiente.blade.php` | Pestañas, modal del ambiente con inventario y modal para terminar la clase. |
| `qrdi.php/public/js/ambientes/lector.js` | Dibuja el ambiente y el inventario en la modal, acepta enviando el QR y solo enciende la cámara si no hay ambiente asignado. |
| `qrdi.php/public/css/dashboard_styles.css` | 4 reglas para que las pestañas ocupen el alto de la vista del instructor. |
| `dashboard_admin`, `ambientes_admin`, `soportes_admin`, `usuarios` (`.blade.php`) | Botón **Ambientes asignados** en el panel izquierdo, con `@puede('ambientes.asignados')`. |
| `sql/01_esquema/02_tablas.sql`, `sql/actualizar.sql`, `sql/02_procedimientos/_todos.sql`, `sql/README.md` | Registran la migración y los procedimientos nuevos. |
| `qrdi.php/tests/Feature/AmbienteRutaTest.php`, `qrdi.java/.../AmbientesModelTest.java` | Tests ajustados al envío de `qr` y tests de las rutas nuevas. |

No se modificó ningún archivo del módulo de inventario.

### Cómo se comunican los dos JS de la vista del instructor

```
mi_ambiente.js                                   lector.js
──────────────                                   ─────────
al cargar → GET /ambiente/mi-asignacion
  sin ambiente ── evento 'qrdi:iniciar-lector' ──► enciende la cámara
                                                 lee QR → modal → Aceptar
  vuelve a consultar ◄── 'qrdi:asignacion-registrada' ── (asignación OK, apaga cámara)
  muestra "Mi ambiente"
```

## Pruebas

| Suite | Resultado |
|---|---|
| Java (`mvnw test`) | 19 de 19 pasan, incluidos los 5 nuevos de `AsignarAmbienteModelTest`. |
| Laravel `AmbienteRutaTest` | 17 de 17 pasan, 6 de ellos nuevos. |
| Laravel completo (`php artisan test`) | 52 de 54 pasan. Los 2 que fallan (`ExampleTest` y `ViewsSmokeTest` "login") esperan 200 en `/`, pero esa ruta redirige al login de Java (302). No están relacionados con este cambio. |

**Sin probar todavía:**
- Los procedimientos y la migración no se ejecutaron contra una base real.
- El flujo no se probó en el navegador ni con la cámara.
- No había Node disponible para revisar la sintaxis de los JS.

Antes de cerrar, prueba el flujo completo con un instructor y un usuario de recepción.

## Pendiente o fuera de alcance

- **Comparación de inventario, rechazo de entregas y reportes de novedades:** fuera de alcance por decisión del equipo.
- **`qrdi.java/Scripts_BD/`:** no se actualizó. Los cambios están solo en `sql/`.
- **Botón "Ambientes asignados" en las páginas Java:** las páginas que sirve Java (`inventario.html` y `consultaTablasGeneral.html`) tienen su propio panel izquierdo y no tienen el botón. Solo las usa el administrador.
- **Recepción no se actualiza sola:** la lista se refresca con el botón **Actualizar**, no automáticamente.
