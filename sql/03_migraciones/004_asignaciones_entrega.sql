-- # 2026-11-23 | Prepara INSTRUCTOR_CLASSROOM_ASSIGNMENTS para la entrega de ambientes.
-- # 1. Quita el indice unico (User_ID, Classroom_ID) para guardar una fila por cada uso (historial).
-- # 2. Agrega el estado 'return_pending' (entrega esperando visto bueno de recepcion).
-- # 3. Agrega las columnas de la entrega: fecha, observacion, fecha de visto bueno y quien lo dio.
-- # Ejecutar sobre la base existente. Idempotente y compatible con MySQL 8 y MariaDB.
-- # Despues, instalar los procedimientos de 02_procedimientos/asignacion_ambientes/.

-- # 1. Quitar el indice unico si existe.
SET @sql_migracion = IF(
    EXISTS(SELECT 1 FROM information_schema.STATISTICS
           WHERE TABLE_SCHEMA = DATABASE()
             AND TABLE_NAME = 'INSTRUCTOR_CLASSROOM_ASSIGNMENTS'
             AND INDEX_NAME = 'unique_instructor_classroom'),
    'ALTER TABLE INSTRUCTOR_CLASSROOM_ASSIGNMENTS DROP INDEX unique_instructor_classroom',
    'SELECT 1'
);
PREPARE sentencia FROM @sql_migracion;
EXECUTE sentencia;
DEALLOCATE PREPARE sentencia;

-- # 2. Agregar el estado 'return_pending' (MODIFY se puede repetir sin problema).
ALTER TABLE INSTRUCTOR_CLASSROOM_ASSIGNMENTS
MODIFY COLUMN Assignment_Status ENUM('pending', 'assigned', 'return_pending', 'completed') DEFAULT 'pending';

-- # 3. Agregar las columnas de la entrega si faltan.
SET @sql_migracion = IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA = DATABASE()
             AND TABLE_NAME = 'INSTRUCTOR_CLASSROOM_ASSIGNMENTS'
             AND COLUMN_NAME = 'Return_Requested_At'),
    'SELECT 1',
    'ALTER TABLE INSTRUCTOR_CLASSROOM_ASSIGNMENTS ADD COLUMN Return_Requested_At DATETIME NULL'
);
PREPARE sentencia FROM @sql_migracion;
EXECUTE sentencia;
DEALLOCATE PREPARE sentencia;

SET @sql_migracion = IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA = DATABASE()
             AND TABLE_NAME = 'INSTRUCTOR_CLASSROOM_ASSIGNMENTS'
             AND COLUMN_NAME = 'Return_Observation'),
    'SELECT 1',
    'ALTER TABLE INSTRUCTOR_CLASSROOM_ASSIGNMENTS ADD COLUMN Return_Observation VARCHAR(500) NULL'
);
PREPARE sentencia FROM @sql_migracion;
EXECUTE sentencia;
DEALLOCATE PREPARE sentencia;

SET @sql_migracion = IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA = DATABASE()
             AND TABLE_NAME = 'INSTRUCTOR_CLASSROOM_ASSIGNMENTS'
             AND COLUMN_NAME = 'Completed_At'),
    'SELECT 1',
    'ALTER TABLE INSTRUCTOR_CLASSROOM_ASSIGNMENTS ADD COLUMN Completed_At DATETIME NULL'
);
PREPARE sentencia FROM @sql_migracion;
EXECUTE sentencia;
DEALLOCATE PREPARE sentencia;

-- # La columna y su llave foranea se agregan juntas.
SET @sql_migracion = IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA = DATABASE()
             AND TABLE_NAME = 'INSTRUCTOR_CLASSROOM_ASSIGNMENTS'
             AND COLUMN_NAME = 'Received_By_User_ID'),
    'SELECT 1',
    'ALTER TABLE INSTRUCTOR_CLASSROOM_ASSIGNMENTS ADD COLUMN Received_By_User_ID SMALLINT UNSIGNED NULL, ADD CONSTRAINT fk_assignment_received_by FOREIGN KEY (Received_By_User_ID) REFERENCES USERS(User_ID) ON DELETE SET NULL ON UPDATE CASCADE'
);
PREPARE sentencia FROM @sql_migracion;
EXECUTE sentencia;
DEALLOCATE PREPARE sentencia;
