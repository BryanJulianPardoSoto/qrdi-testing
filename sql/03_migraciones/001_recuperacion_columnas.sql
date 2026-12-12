-- # 2026-11-11 | Agrega Authorization_Token e Intentos a RECOVER_PASSWORD si faltan.
-- # Ejecutar sobre la base existente. Idempotente.
-- # Despues, reinstalar los procedimientos de 02_procedimientos/recuperacion_contrasena/.

SET @sql_columna = IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'RECOVER_PASSWORD'
             AND COLUMN_NAME = 'Authorization_Token'),
    'SELECT 1',
    'ALTER TABLE RECOVER_PASSWORD ADD COLUMN Authorization_Token VARCHAR(255) NULL'
);
PREPARE sentencia FROM @sql_columna;
EXECUTE sentencia;
DEALLOCATE PREPARE sentencia;

SET @sql_columna = IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'RECOVER_PASSWORD'
             AND COLUMN_NAME = 'Intentos'),
    'SELECT 1',
    'ALTER TABLE RECOVER_PASSWORD ADD COLUMN Intentos INT NOT NULL DEFAULT 0'
);
PREPARE sentencia FROM @sql_columna;
EXECUTE sentencia;
DEALLOCATE PREPARE sentencia;
