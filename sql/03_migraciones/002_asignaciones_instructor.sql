-- # 2026-11-15 | Crea INSTRUCTOR_CLASSROOM_ASSIGNMENTS y agrega Assignment_Status si faltan.
-- # Ejecutar sobre la base existente. Idempotente y compatible con MySQL 8 y MariaDB.
-- # Despues, reinstalar 02_procedimientos/consultas/CONSULTA_TABLAS_DINAMICA.sql.

-- # Crear la tabla de asignación de ambientes a instructores si no existe
CREATE TABLE IF NOT EXISTS INSTRUCTOR_CLASSROOM_ASSIGNMENTS (
    Assignment_ID INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    User_ID SMALLINT UNSIGNED NOT NULL,
    Classroom_ID SMALLINT UNSIGNED NOT NULL,
    Is_Active BOOLEAN NOT NULL DEFAULT TRUE,
    Assignment_Status ENUM('pending', 'assigned', 'completed') DEFAULT 'pending',
    Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    Updated_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_instructor_classroom (User_ID, Classroom_ID),
    FOREIGN KEY (User_ID) REFERENCES USERS(User_ID)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (Classroom_ID) REFERENCES CLASSROOMS(Classroom_ID)
        ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_user_active (User_ID, Is_Active),
    INDEX idx_classroom_active (Classroom_ID, Is_Active),
    INDEX idx_user_assigned (User_ID, Assignment_Status)
);

-- # Agregar columna Assignment_Status si la tabla ya existia sin ella.
-- # Se usa information_schema porque MySQL 8 no soporta ADD COLUMN IF NOT EXISTS.
SET @sql_migracion = IF(
    EXISTS(SELECT 1 FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA = DATABASE()
             AND TABLE_NAME = 'INSTRUCTOR_CLASSROOM_ASSIGNMENTS'
             AND COLUMN_NAME = 'Assignment_Status'),
    'SELECT 1',
    'ALTER TABLE INSTRUCTOR_CLASSROOM_ASSIGNMENTS ADD COLUMN Assignment_Status ENUM(''pending'', ''assigned'', ''completed'') DEFAULT ''pending'''
);
PREPARE sentencia FROM @sql_migracion;
EXECUTE sentencia;
DEALLOCATE PREPARE sentencia;

-- # Crear el indice idx_user_assigned si no existe (mismo motivo).
SET @sql_migracion = IF(
    EXISTS(SELECT 1 FROM information_schema.STATISTICS
           WHERE TABLE_SCHEMA = DATABASE()
             AND TABLE_NAME = 'INSTRUCTOR_CLASSROOM_ASSIGNMENTS'
             AND INDEX_NAME = 'idx_user_assigned'),
    'SELECT 1',
    'ALTER TABLE INSTRUCTOR_CLASSROOM_ASSIGNMENTS ADD INDEX idx_user_assigned (User_ID, Assignment_Status)'
);
PREPARE sentencia FROM @sql_migracion;
EXECUTE sentencia;
DEALLOCATE PREPARE sentencia;

-- # DATOS DE EJEMPLO: Asignar ambientes a instructores (descomenta para usar)
-- # Reemplaza los IDs con los valores reales de tu base de datos
-- # INSERT INTO INSTRUCTOR_CLASSROOM_ASSIGNMENTS (User_ID, Classroom_ID)
-- # VALUES 
-- #     (5, 1),  -- Instructor con ID 5 asignado al Ambiente 1
-- #     (5, 2),  -- Instructor con ID 5 asignado al Ambiente 2
-- #     (6, 3);  -- Instructor con ID 6 asignado al Ambiente 3

