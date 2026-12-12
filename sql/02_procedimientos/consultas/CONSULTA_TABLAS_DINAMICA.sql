-- # Modulo: consultas | Procedimiento: CONSULTA_TABLAS_DINAMICA
-- # Busqueda dinamica por tabla/columna (lista blanca de tablas).
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS CONSULTA_TABLAS_DINAMICA;

DELIMITER $$

CREATE PROCEDURE CONSULTA_TABLAS_DINAMICA(
    IN p_tabla VARCHAR(64),
    IN p_columna VARCHAR(64),
    IN p_valor VARCHAR(255)
)
BEGIN
    DECLARE v_tabla_existe INT DEFAULT 0;
    DECLARE v_columna_existe INT DEFAULT 0;

    IF p_tabla IS NULL OR p_tabla NOT IN (
        'ROLES',
        'USERS',
        'USER_ROLES',
        'QRCODE',
        'CLASSROOMS',
        'PRODUCTS',
        'INVENTORIES',
        'REPORTS',
        'SUPPORT',
        'FREQUENT_QUESTION',
        'RECOVER_PASSWORD',
        'INSTRUCTOR_CLASSROOM_ASSIGNMENTS'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La tabla no existe o no esta permitida.';
    END IF;

    SELECT COUNT(*) INTO v_tabla_existe
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = p_tabla;

    IF v_tabla_existe = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La tabla no existe.';
    END IF;

    SELECT COUNT(*) INTO v_columna_existe
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = p_tabla
      AND COLUMN_NAME = p_columna
      AND NOT (
          (p_tabla = 'USERS' AND p_columna = 'User_Password')
          OR (p_tabla = 'RECOVER_PASSWORD'
              AND p_columna IN ('Recover_Code', 'Authorization_Token'))
      );

    IF v_columna_existe = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La columna no existe o no esta permitida.';
    END IF;

    SET @consulta_tablas_sql = CONCAT(
        'SELECT ',
        QUOTE(p_columna),
        ' AS Columna, CAST(`',
        REPLACE(p_columna, '`', '``'),
        '` AS CHAR) AS Valor FROM `',
        REPLACE(p_tabla, '`', '``'),
        '` WHERE CAST(`',
        REPLACE(p_columna, '`', '``'),
        '` AS CHAR) LIKE ? LIMIT 100'
    );
    SET @consulta_tablas_valor = CONCAT('%', p_valor, '%');

    PREPARE consulta_tablas_sentencia FROM @consulta_tablas_sql;
    EXECUTE consulta_tablas_sentencia USING @consulta_tablas_valor;
    DEALLOCATE PREPARE consulta_tablas_sentencia;
END $$

DELIMITER ;
