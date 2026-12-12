-- # ACTUALIZACION DE UNA BASE EXISTENTE (conserva los datos).
-- # Haz una copia de seguridad antes. Ejecutar desde la carpeta sql/:
-- #   cd C:\xampp\htdocs\qrdi\sql
-- #   "C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe" -u root -p < actualizar.sql
-- # Todas las migraciones son idempotentes y los procedimientos se recrean.

USE qrdi;

SOURCE 01_esquema/02_tablas.sql;
SOURCE 01_esquema/03_datos_iniciales.sql;
SOURCE 03_migraciones/001_recuperacion_columnas.sql;
SOURCE 03_migraciones/002_asignaciones_instructor.sql;
SOURCE 03_migraciones/003_inventario_descripcion.sql;
SOURCE 03_migraciones/004_asignaciones_entrega.sql;
SOURCE 02_procedimientos/_todos.sql;
