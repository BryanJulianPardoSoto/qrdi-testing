# Análisis: asignación de ambientes a instructores

> Estado: propuesta para revisión del equipo · Fecha: 2026-11-23
> Alcance: módulo de asignación de ambientes (instructor, recepción y auditoría de inventario).
> Este documento no implica cambios en el código todavía.

## Contenido

1. [Estado actual](#1-estado-actual)
2. [Problemas a corregir antes de avanzar](#2-problemas-a-corregir-antes-de-avanzar)
3. [Ciclo de vida propuesto](#3-ciclo-de-vida-propuesto)
4. [Cambios en la base de datos](#4-cambios-en-la-base-de-datos)
5. [Endpoints](#5-endpoints)
6. [Pantallas](#6-pantallas)
7. [Plan de trabajo por fases](#7-plan-de-trabajo-por-fases)
8. [Decisiones pendientes](#8-decisiones-pendientes)

---

## 1. Estado actual

Hoy el instructor (rol 5) escanea el QR del ambiente, ve sus datos e inventario
y acepta la asignación, que queda registrada en `INSTRUCTOR_CLASSROOM_ASSIGNMENTS`.
Si ya tiene un ambiente asignado, el escaneo se rechaza.

### Archivos involucrados

| Capa | Archivo |
|---|---|
| Vista | [qrdi.php/resources/views/ambiente.blade.php](../qrdi.php/resources/views/ambiente.blade.php) |
| JS del lector | [qrdi.php/public/js/ambientes/lector.js](../qrdi.php/public/js/ambientes/lector.js) |
| Proxy Laravel → Java | [qrdi.php/app/Http/Controllers/AmbientesController.php](../qrdi.php/app/Http/Controllers/AmbientesController.php) (`consultar_ambiente_qr_java`, `asignar_ambiente_java`) |
| Rutas | [qrdi.php/routes/web.php](../qrdi.php/routes/web.php) (grupo `permiso:ambientes.escanear`) |
| Controlador Java | [qrdi.java/.../controllers/AmbientesController.java](../qrdi.java/src/main/java/qrdi/java/controllers/AmbientesController.java) |
| Modelo Java | [qrdi.java/.../models/AmbientesModel.java](../qrdi.java/src/main/java/qrdi/java/models/AmbientesModel.java) |
| Permisos | [qrdi.php/config/permisos.php](../qrdi.php/config/permisos.php) |

### Flujo

```mermaid
sequenceDiagram
    autonumber
    actor I as Instructor
    participant V as ambiente.blade + lector.js
    participant L as Laravel (AmbientesController.php)
    participant J as Java (AmbientesController.java)
    participant DB as MySQL

    I->>V: Abre /ambiente y apunta la cámara
    V->>L: GET /ambiente/consultar-qr?qr=...
    L->>J: Reenvía con cookie JSESSIONID
    J->>DB: ¿El instructor tiene asignación activa? (ICA: Is_Active=1, 'assigned')
    alt Ya tiene ambiente
        J-->>V: 409 "ya tiene un ambiente asignado"
    else No tiene
        J->>DB: CLASSROOMS ⋈ QRCODE (STATE=1)
        J->>DB: INVENTORIES del ambiente (Is_Active=1)
        J-->>V: 200 {ambiente, inventario}
        V->>I: Modal "QR correcto ¿Ver información?"
        I->>V: "Sí" → tabla debajo del lector + botón "Aceptar asignación"
        I->>V: Aceptar asignación
        V->>L: POST /ambiente/asignar (classroomId)
        L->>J: Reenvía
        Note over J,DB: Transacción: USERS FOR UPDATE → revalida asignación →<br/>CLASSROOMS FOR UPDATE → INSERT ... ON DUPLICATE KEY UPDATE
        J-->>V: 200 "Ambiente asignado exitosamente"
    end
```

*ICA = `INSTRUCTOR_CLASSROOM_ASSIGNMENTS`.*

---

## 2. Problemas a corregir antes de avanzar

| # | Problema | Impacto | Corrección propuesta |
|---|---|---|---|
| **A** | Solo se valida que *el instructor* no tenga otro ambiente. **No se valida que *el ambiente* no esté asignado a otro instructor** ([AmbientesModel.java:162-177](../qrdi.java/src/main/java/qrdi/java/models/AmbientesModel.java#L162-L177)). | Dos instructores pueden quedar asignados al mismo ambiente. | Dentro de la misma transacción, después del `FOR UPDATE` sobre `CLASSROOMS`, verificar que no exista una asignación activa para ese `Classroom_ID`. Validarlo también en `consultar-qr` para avisar antes. |
| **B** | La tabla tiene `UNIQUE (User_ID, Classroom_ID)` y el insert usa `ON DUPLICATE KEY UPDATE`. | Si el instructor vuelve a tomar el mismo ambiente, **se sobrescribe la fila anterior**. No hay historial, y la auditoría de cierre necesita una fila por cada uso. | Eliminar el índice único: cada asignación es una fila nueva. |
| **C** | `/ambiente/asignar` recibe `classroomId` desde el navegador y no comprueba que corresponda al QR escaneado. | Se puede asignar cualquier ambiente enviando un ID a mano, sin estar físicamente en él. | Enviar el código `qr` en lugar del ID y resolver el ambiente en Java. |
| **D** | Existen dos carpetas de scripts SQL: `qrdi.java/Scripts_BD/` y `sql/`. | Las tablas y procedimientos nuevos podrían quedar repartidos o duplicados. | Acordar una sola carpeta antes de crear la migración nueva (ver [decisiones](#8-decisiones-pendientes)). |

---

## 3. Ciclo de vida propuesto

```mermaid
stateDiagram-v2
    [*] --> ASSIGNED: Instructor escanea y acepta<br/>(se guarda inventario de APERTURA)
    ASSIGNED --> RETURN_PENDING: Instructor "Entregar ambiente"<br/>(registra inventario de CIERRE)
    RETURN_PENDING --> COMPLETED: Recepción acepta la entrega
    RETURN_PENDING --> ASSIGNED: Recepción rechaza (con observación)
    COMPLETED --> [*]: Is_Active = 0 → ambiente libre
```

| Estado | Significado | ¿Ambiente bloqueado? | ¿Instructor puede escanear otro? |
|---|---|---|---|
| `assigned` | En clase | Sí | No |
| `return_pending` | Entrega enviada, en revisión por recepción | Sí | No |
| `completed` | Entrega aceptada | No | Sí |

**Recomendación:** mantener el ambiente y el instructor bloqueados hasta que
recepción acepte la entrega. Así, si recepción rechaza, la asignación vuelve al
mismo instructor sin generar conflictos.

---

## 4. Cambios en la base de datos

### Modelo

```mermaid
erDiagram
    USERS ||--o{ INSTRUCTOR_CLASSROOM_ASSIGNMENTS : "instructor (User_ID)"
    USERS ||--o{ INSTRUCTOR_CLASSROOM_ASSIGNMENTS : "recepción (Received_By_User_ID)"
    CLASSROOMS ||--o{ INSTRUCTOR_CLASSROOM_ASSIGNMENTS : ""
    INSTRUCTOR_CLASSROOM_ASSIGNMENTS ||--o{ ASSIGNMENT_INVENTORY_CHECKS : ""
    INVENTORIES ||--o{ ASSIGNMENT_INVENTORY_CHECKS : ""

    INSTRUCTOR_CLASSROOM_ASSIGNMENTS {
        int Assignment_ID PK
        smallint User_ID FK
        smallint Classroom_ID FK
        bool Is_Active
        enum Assignment_Status "pending|assigned|return_pending|completed"
        datetime Assigned_At "nuevo"
        datetime Return_Requested_At "nuevo"
        datetime Completed_At "nuevo"
        smallint Received_By_User_ID FK "nuevo"
        varchar Return_Observation "nuevo"
    }

    ASSIGNMENT_INVENTORY_CHECKS {
        int Check_ID PK
        int Assignment_ID FK
        bigint Inventory_ID FK
        enum Check_Type "apertura|cierre"
        int Expected_Quantity
        int Reported_Quantity
        enum Reported_State "Buen estado|Mal estado"
        varchar Observation
        timestamp Created_At
    }
```

### Detalle

**`INSTRUCTOR_CLASSROOM_ASSIGNMENTS` (modificar)**

- Eliminar `UNIQUE unique_instructor_classroom` (problema B).
- Ampliar `Assignment_Status` a `ENUM('pending','assigned','return_pending','completed')`. Se conserva `pending` por compatibilidad.
- Agregar `Assigned_At`, `Return_Requested_At`, `Completed_At`, `Received_By_User_ID` (FK a `USERS`) y `Return_Observation`.

**`ASSIGNMENT_INVENTORY_CHECKS` (nueva, nivel 3 de la jerarquía de tablas)**

- **Apertura:** se guarda automáticamente al aceptar la asignación. Es una foto del inventario en ese momento.
- **Cierre:** lo llena el instructor al entregar el ambiente.
- Guardar ambas fotos permite comparar aunque el inventario se edite mientras el ambiente está en uso.

Se entrega como una migración idempotente nueva (`004_...`), y se actualiza también el script de tablas para instalaciones desde cero.

### Procedimientos almacenados

Carpeta nueva `asignacion_ambientes/`:

| Procedimiento | Uso |
|---|---|
| `ASIGNACION_REGISTRAR` | Crea la asignación y la foto de apertura en una sola transacción (incluye validaciones A y C). |
| `ASIGNACION_CONSULTAR_ACTIVA` | Asignación activa del instructor, con su estado e inventario. |
| `ASIGNACION_SOLICITAR_ENTREGA` | Pasa a `return_pending` y registra el inventario de cierre. |
| `ASIGNACION_LISTAR` | Listado para recepción, filtrado por estado. |
| `ASIGNACION_ACEPTAR_ENTREGA` | Pasa a `completed`, `Is_Active = 0` y registra quién recibió. |
| `ASIGNACION_RECHAZAR_ENTREGA` | Vuelve a `assigned` con la observación de recepción. |

---

## 5. Endpoints

Todos se implementan en Java y se consumen a través del proxy de Laravel, igual que los actuales.

| Rol | Método y ruta | Estado | Descripción |
|---|---|---|---|
| Instructor | `GET /ambiente/consultar-qr?qr=` | Existe | Agregar la validación A. |
| Instructor | `POST /ambiente/asignar` | Existe | Recibir `qr` en lugar de `classroomId` (problema C). |
| Instructor | `GET /ambiente/mi-asignacion` | Nuevo | Se llama al cargar la vista para decidir qué pestaña mostrar. |
| Instructor | `POST /ambiente/entregar` | Nuevo | Cuerpo: `{ items: [{ inventoryId, cantidad, estado, observacion }], observacion }`. |
| Recepción | `GET /recepcion/asignaciones?estado=` | Nuevo | `assigned` (en uso) o `return_pending` (por revisar). |
| Recepción | `GET /recepcion/asignaciones/{id}` | Nuevo | Detalle con la comparación apertura vs cierre. |
| Recepción | `POST /recepcion/asignaciones/{id}/aceptar` | Nuevo | Acepta la entrega. |
| Recepción | `POST /recepcion/asignaciones/{id}/rechazar` | Nuevo | Cuerpo: `{ observacion }`. |

**Permisos nuevos** en `config/permisos.php`:

```php
'ambientes.entregar'  => [5],     // Instructor
'ambientes.asignados' => [1, 4],  // Administrador, Recepción
```

---

## 6. Pantallas

### 6.1 Modal al escanear (instructor)

Reemplaza el modal intermedio "¿Ver información?" y la tabla que hoy aparece
debajo del lector. Es un solo modal `modal-lg`, en pantalla completa en el celular
(`modal-fullscreen-sm-down`).

```
┌──────────────────────────────────────────────┐
│ 🏫 Ambiente 204                ● Disponible   │
│ Capacidad 30 · Obs: Proyector nuevo          │
├──────────────────────────────────────────────┤
│ Inventario (12)                              │
│ Artículo         Cant.   Estado              │
│ Silla             30     Buen estado         │
│ Proyector          1     Buen estado         │
│ …                (con scroll)                │
├──────────────────────────────────────────────┤
│            [Cancelar]  [✓ Aceptar asignación] │
└──────────────────────────────────────────────┘
```

### 6.2 Vista `/ambiente` del instructor con dos pestañas

```
 [ Escanear QR ]  [ Mi ambiente ● ]
┌──────────────────────────────────────┐
│ Ambiente 204           ● En clase    │
│ Desde 07:02 · 12 artículos           │
│                                      │
│ [Ver inventario]                     │
│ [⚠ Reportar novedad]  (módulo futuro, deshabilitado) │
│ [⇥ Entregar ambiente]                │
└──────────────────────────────────────┘
```

Comportamiento:

- Al cargar la vista se consulta `GET /ambiente/mi-asignacion`.
  - **Sin asignación:** se abre "Escanear QR" y se enciende la cámara.
  - **`assigned`:** se abre "Mi ambiente" y **no se enciende la cámara**.
  - **`return_pending`:** la tarjeta muestra "Entrega en revisión por recepción", sin botones.
- **Entregar ambiente** abre un modal con el inventario. Por cada artículo se ve la
  cantidad esperada y se llenan la cantidad real, el estado y una observación.
  Ese formulario es el **inventario de cierre**.

### 6.3 Recepción: "Ambientes asignados"

Botón nuevo en el panel izquierdo de [dashboard_admin.blade.php](../qrdi.php/resources/views/dashboard_admin.blade.php),
protegido con `@puede('ambientes.asignados')`, igual que los botones existentes.

```
 [ En uso ]  [ Entregas por revisar (3) ]
┌────────────────────────────────────────────────────────┐
│ Ambiente │ Instructor     │ Desde  │ Entregado │        │
│ 204      │ Ana Gómez      │ 07:02  │ 12:58     │ [Ver]  │
│ 310      │ Luis Rojas     │ 08:15  │ 13:05     │ [Ver]  │
└────────────────────────────────────────────────────────┘

Modal "Revisar entrega – Ambiente 204"
┌──────────────────────────────────────────────────────┐
│ Artículo    Apertura   Cierre   Estado     Obs.      │
│ Silla          30        29     Buen est.  1 dañada  │ ← diferencia en rojo
│ Proyector       1         1     Buen est.            │
│ Observación del instructor: ...                      │
├──────────────────────────────────────────────────────┤
│        [Rechazar con observación]  [✓ Aceptar entrega] │
└──────────────────────────────────────────────────────┘
```

- **En uso:** ambientes con estado `assigned`.
- **Entregas por revisar:** estado `return_pending`. El contador puede actualizarse
  con una consulta periódica (por ejemplo, cada 30 segundos).

### 6.4 Flujo completo

```mermaid
sequenceDiagram
    autonumber
    actor I as Instructor
    participant S as Sistema
    actor R as Recepción

    I->>S: Escanea QR → modal con ambiente e inventario
    I->>S: Acepta asignación
    S->>S: Crea asignación (assigned) + foto de APERTURA
    S-->>I: Pestaña "Mi ambiente"
    Note over I: Clase en curso<br/>(futuro: reportar novedades)
    I->>S: Entregar ambiente + inventario de CIERRE
    S->>S: Estado return_pending
    S-->>R: Aparece en "Entregas por revisar"
    R->>S: Revisa apertura vs cierre
    alt Acepta
        R->>S: Aceptar entrega
        S->>S: completed · Is_Active = 0 · Received_By_User_ID
        S-->>I: Puede escanear un nuevo ambiente
    else Rechaza
        R->>S: Rechazar con observación
        S->>S: Vuelve a assigned
        S-->>I: Ve la observación y vuelve a entregar
    end
```

---

## 7. Plan de trabajo por fases

| Fase | Entregable | Depende de |
|---|---|---|
| **0. Base** | Correcciones A, B y C. Migración `004` con cambios a la tabla de asignaciones y la tabla de inventario. Procedimientos de `asignacion_ambientes/`. | Decisión sobre la carpeta de scripts |
| **1. Modal de escaneo** | Modal nuevo con datos del ambiente, inventario y botón "Aceptar asignación". Solo frontend. | — |
| **2. Pestañas del instructor** | `GET /ambiente/mi-asignacion` y pestañas "Escanear QR" / "Mi ambiente". | Fase 0 |
| **3. Entrega con inventario de cierre** | `POST /ambiente/entregar` y su modal. | Fases 0 y 2 |
| **4. Recepción** | Permiso, botón en el panel izquierdo, vista, listado, aceptar y rechazar. | Fases 0 y 3 |
| **5. Reportar novedades (futuro)** | Puede reutilizar la tabla `REPORTS` agregando `Assignment_ID`. | Fase 2 |

En cada fase se amplían los tests existentes:
`qrdi.java/src/test/java/qrdi/java/models/AmbientesModelTest.java`,
`qrdi.java/src/test/java/qrdi/java/controllers/AmbientesControllerTest.java` y
`qrdi.php/tests/Feature/AmbienteRutaTest.php`.

---

## 8. Decisiones pendientes

| # | Pregunta | Recomendación |
|---|---|---|
| 1 | ¿Recepción puede corregir las cantidades al recibir, o solo aceptar o rechazar? | Solo aceptar o rechazar con observación. Las correcciones del inventario se hacen desde el módulo de inventario. |
| 2 | ¿Qué carpeta de scripts SQL queda como oficial: `sql/` o `qrdi.java/Scripts_BD/`? | Una sola, compartida por Java y Laravel, porque ambos usan la misma base. |
| 3 | ¿El ambiente y el instructor siguen bloqueados mientras la entrega está en revisión? | Sí, hasta que recepción acepte (ver [sección 3](#3-ciclo-de-vida-propuesto)). |
| 4 | ¿El administrador también ve "Ambientes asignados"? | Sí: `'ambientes.asignados' => [1, 4]`. |
