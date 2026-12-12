-- Ejecutar sobre la base de datos existente, despues de seleccionar qrdi.
-- Aqui se almacenan CREATE TABLE, ALTER TABLE, columnas e indices nuevos.
USE qrdi;

-- Recuperacion de contraseña
SET @sql_columna = IF(
    EXISTS(
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'RECOVER_PASSWORD'
          AND COLUMN_NAME = 'Authorization_Token'
    ),
    'SELECT 1',
    'ALTER TABLE RECOVER_PASSWORD ADD COLUMN Authorization_Token VARCHAR(255) NULL'
);
PREPARE sentencia FROM @sql_columna;
EXECUTE sentencia;
DEALLOCATE PREPARE sentencia;

SET @sql_columna = IF(
    EXISTS(
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'RECOVER_PASSWORD'
          AND COLUMN_NAME = 'Intentos'
    ),
    'SELECT 1',
    'ALTER TABLE RECOVER_PASSWORD ADD COLUMN Intentos INT NOT NULL DEFAULT 0'
);
PREPARE sentencia FROM @sql_columna;
EXECUTE sentencia;
DEALLOCATE PREPARE sentencia;

-- Inventario
ALTER TABLE INVENTORIES
MODIFY COLUMN Product_Description VARCHAR(1000) NULL;

-- Asignacion de ambientes a instructores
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

SET @sql_columna = IF(
    EXISTS(
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'INSTRUCTOR_CLASSROOM_ASSIGNMENTS'
          AND COLUMN_NAME = 'Assignment_Status'
    ),
    'SELECT 1',
    CONCAT(
        'ALTER TABLE INSTRUCTOR_CLASSROOM_ASSIGNMENTS ',
        'ADD COLUMN Assignment_Status ENUM(',
        CHAR(39), 'pending', CHAR(39), ', ',
        CHAR(39), 'assigned', CHAR(39), ', ',
        CHAR(39), 'completed', CHAR(39),
        ') DEFAULT ', CHAR(39), 'pending', CHAR(39)
    )
);
PREPARE sentencia FROM @sql_columna;
EXECUTE sentencia;
DEALLOCATE PREPARE sentencia;

