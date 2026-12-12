-- # INSTALACION DESDE CERO (base vacia).
-- # Ejecutar desde la carpeta sql/ con el cliente mysql (SOURCE no funciona en Workbench/phpMyAdmin):
-- #   cd C:\xampp\htdocs\qrdi\sql
-- #   "C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe" -u root -p < instalar.sql
-- # No hace falta correr 03_migraciones/: 02_tablas.sql ya tiene el esquema actual.

SOURCE 01_esquema/01_base_datos.sql;
SOURCE 01_esquema/02_tablas.sql;
SOURCE 01_esquema/03_datos_iniciales.sql;
SOURCE 02_procedimientos/_todos.sql;
