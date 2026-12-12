-- Se reemplazan los procedimientos existentes para corregir sus resultados,
-- el registro del código y el límite de intentos por solicitud.
DROP PROCEDURE IF EXISTS RECOVER_PASSWORD_SEARCH_USER;
DROP PROCEDURE IF EXISTS INSERTAR_TOKEN;
DROP PROCEDURE IF EXISTS VERIFICAR_CODIGO;
DROP PROCEDURE IF EXISTS ACTUALIZAR_CONTRASENA;

DELIMITER //
CREATE PROCEDURE RECOVER_PASSWORD_SEARCH_USER(IN email VARCHAR(150))
BEGIN
    SELECT User_ID, Email_Address, User_Name
    FROM USERS WHERE Email_Address = email LIMIT 1;
END //

CREATE PROCEDURE INSERTAR_TOKEN(
    IN p_user_id INT,
    IN p_recovery_code VARCHAR(6),
    IN p_fecha_expiracion DATETIME
)
BEGIN
    DECLARE v_user_id SMALLINT UNSIGNED;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;
    SELECT User_ID INTO v_user_id FROM USERS WHERE User_ID = p_user_id FOR UPDATE;
    UPDATE RECOVER_PASSWORD
    SET Estate = 'INVALIDADO'
    WHERE User_ID = p_user_id AND Estate IN ('PENDIENTE', 'VERIFICADO');
    INSERT INTO RECOVER_PASSWORD (User_ID, Recover_Code, Estate, Expire_Date)
    VALUES (p_user_id, p_recovery_code, 'PENDIENTE', p_fecha_expiracion);
    COMMIT;
END //

CREATE PROCEDURE VERIFICAR_CODIGO(
    IN p_correo VARCHAR(100),
    IN p_codigo VARCHAR(255),
    IN p_token VARCHAR(255)
)
BEGIN
    DECLARE v_id_recuperacion INT DEFAULT NULL;
    DECLARE v_codigo VARCHAR(255);
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_id_recuperacion = NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;
    SELECT rp.Recover_ID, rp.Recover_Code INTO v_id_recuperacion, v_codigo
    FROM RECOVER_PASSWORD rp INNER JOIN USERS u ON u.User_ID = rp.User_ID
    WHERE u.Email_Address = p_correo AND rp.Estate = 'PENDIENTE'
      AND rp.Expire_Date > NOW()
    ORDER BY rp.Recover_ID DESC LIMIT 1 FOR UPDATE;

    IF v_id_recuperacion IS NOT NULL AND BINARY v_codigo = BINARY p_codigo THEN
        UPDATE RECOVER_PASSWORD SET Authorization_Token = p_token, Estate = 'VERIFICADO'
        WHERE Recover_ID = v_id_recuperacion;
        COMMIT;
        SELECT 1 AS resultado;
    ELSE
        IF v_id_recuperacion IS NOT NULL THEN
            UPDATE RECOVER_PASSWORD
            SET Estate = IF(Intentos + 1 >= 5, 'INVALIDADO', Estate),
                Intentos = Intentos + 1
            WHERE Recover_ID = v_id_recuperacion;
        END IF;
        COMMIT;
        SELECT 0 AS resultado;
    END IF;
END //

CREATE PROCEDURE ACTUALIZAR_CONTRASENA(
    IN p_token VARCHAR(255),
    IN p_password_hash VARCHAR(255)
)
BEGIN
    DECLARE v_id_usuario SMALLINT UNSIGNED DEFAULT NULL;
    DECLARE v_id_recuperacion INT DEFAULT NULL;
    DECLARE CONTINUE HANDLER FOR NOT FOUND
        SET v_id_recuperacion = NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT Recover_ID, User_ID
    INTO v_id_recuperacion, v_id_usuario
    FROM RECOVER_PASSWORD
    WHERE Authorization_Token = p_token
      AND Estate = 'VERIFICADO'
      AND Expire_Date > NOW()
    ORDER BY Recover_ID DESC
    LIMIT 1
    FOR UPDATE;

    IF v_id_recuperacion IS NOT NULL THEN
        UPDATE USERS
        SET User_Password = p_password_hash
        WHERE User_ID = v_id_usuario;

        UPDATE RECOVER_PASSWORD
        SET Estate = 'UTILIZADO'
        WHERE Recover_ID = v_id_recuperacion;

        COMMIT;
        SELECT 1 AS resultado;
    ELSE
        ROLLBACK;
        SELECT 0 AS resultado;
    END IF;
END //
DELIMITER ;
