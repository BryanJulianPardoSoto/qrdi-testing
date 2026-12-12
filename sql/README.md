# Base de datos `qrdi`

Scripts SQL compartidos por `qrdi.java` (Spring) y `qrdi.php` (Laravel). Ambas
aplicaciones usan la misma base, por eso esta carpeta vive en la raíz del repo.

```
sql/
├── instalar.sql                  # Base vacía → todo (esquema + semillas + procedimientos)
├── actualizar.sql                # Base existente → migraciones + reinstala procedimientos
├── 01_esquema/
│   ├── 01_base_datos.sql         # CREATE DATABASE qrdi
│   ├── 02_tablas.sql             # Todas las tablas, ordenadas por jerarquía de FK
│   └── 03_datos_iniciales.sql    # Roles (INSERT IGNORE)
├── 02_procedimientos/            # Un archivo por procedimiento, carpeta por módulo
│   ├── _todos.sql                # Instala todos los procedimientos
│   ├── inicio_sesion/            # VALIDACION_USUARIOS, CONSULTAR_ROL, SELECCION_ROL
│   ├── administrador_predeterminado/  # REVISION_USUARIOS, AGREGAR_ADMIN, INSERTAR_ADMINISTRADOR
│   ├── recuperacion_contrasena/  # RECOVER_PASSWORD_SEARCH_USER, INSERTAR_TOKEN,
│   │                             # VERIFICAR_CODIGO, ACTUALIZAR_CONTRASENA
│   ├── inventario/               # INVENTORY_REGISTRAR/CONSULTAR/CONSULTAR_ESPE/ACTUALIZAR/ELIMINAR
│   ├── consultas/                # CONSULTA_TABLAS_DINAMICA
│   ├── ambientes/                # AMBIENTE_CONSULTAR_QR/TIENE_ASIGNACION/CONSULTAR_INVENTARIO
│   └── asignacion_ambientes/     # ASIGNACION_REGISTRAR/CONSULTAR_ACTIVA/TERMINAR/LISTAR/LISTAR_ACEPTADAS/ACEPTAR_ENTREGA
├── 03_migraciones/               # Cambios de estructura para bases ya creadas (idempotentes)
└── obsoleto/                     # Scripts antiguos, solo como referencia. NO ejecutar.
```

## Orden de las tablas (`02_tablas.sql`)

| Nivel | Tablas | Depende de |
|---|---|---|
| 0 | `ROLES`, `USERS`, `QRCODE`, `FREQUENT_QUESTION` | — |
| 1 | `USER_ROLES`, `CLASSROOMS`, `SUPPORT`, `RECOVER_PASSWORD` | nivel 0 |
| 2 | `INSTRUCTOR_CLASSROOM_ASSIGNMENTS`, `INVENTORIES`, `REPORTS` | `CLASSROOMS`, `USERS` |

## Uso

`SOURCE` es un comando del cliente `mysql`: ejecuta los instaladores **desde
esta carpeta** con la consola (no funciona en Workbench ni phpMyAdmin).

```bat
cd C:\xampp\htdocs\qrdi\sql
"C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe" -u root -p < instalar.sql
```

- **Base nueva:** `instalar.sql`. No hace falta correr las migraciones:
  `02_tablas.sql` ya tiene el esquema actual.
- **Base existente:** copia de seguridad y luego `actualizar.sql`.
- **Desde Workbench:** abre y ejecuta los archivos individuales en el mismo orden
  que listan `instalar.sql` / `_todos.sql`, con la base `qrdi` seleccionada.

Todos los archivos de procedimientos empiezan con `DROP PROCEDURE IF EXISTS`, así
que se pueden re-ejecutar sin errores.

## Convenciones para cambios nuevos

- **Nueva tabla:** agrégala a `02_tablas.sql` en el nivel que le corresponda
  **y** crea una migración `03_migraciones/NNN_descripcion.sql` para bases existentes.
- **Columna nueva o cambio de tipo:** actualiza la definición en `02_tablas.sql`
  **y** crea una migración idempotente (ver `001_...` como plantilla; MySQL 8 no
  soporta `ADD COLUMN IF NOT EXISTS`). Agrégala a `actualizar.sql`.
- **Procedimiento nuevo:** un archivo `NOMBRE.sql` en la carpeta de su módulo,
  con `DROP PROCEDURE IF EXISTS` al inicio, y agrégalo a `_todos.sql`.
- **Cambiar un procedimiento:** edita su archivo; no se copian procedimientos en
  las migraciones.
