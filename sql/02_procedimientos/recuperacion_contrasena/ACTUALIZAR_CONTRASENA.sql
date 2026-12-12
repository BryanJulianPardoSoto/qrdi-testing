-- # Modulo: recuperacion_contrasena | Procedimiento: ACTUALIZAR_CONTRASENA
-- # Paso 3: cambia la contrasena con el token.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS ACTUALIZAR_CONTRASENA;

DELIMITER $$

-- # Tercer y ultimo paso: cambia la contraseña usando el token obtenido al verificar el codigo.
-- # Parametros: p_token -> token guardado por VERIFICAR_CODIGO; p_password_hash -> contraseña nueva ya cifrada (BCrypt).
-- # Devuelve una fila con 'resultado': 1 = contraseña cambiada, 0 = token invalido, vencido o ya usado.
CREATE PROCEDURE ACTUALIZAR_CONTRASENA(
    IN p_token VARCHAR(255),
    IN p_password_hash VARCHAR(255)
)
BEGIN

    -- # ID del usuario dueño de la solicitud (NULL mientras no se encuentre)
    DECLARE v_id_usuario SMALLINT UNSIGNED DEFAULT NULL;

    -- # ID de la solicitud de recuperacion encontrada (NULL si no hay ninguna valida)
    DECLARE v_id_recuperacion INT DEFAULT NULL;

    -- # Si el SELECT ... INTO no encuentra filas, deja el ID en NULL en lugar de fallar
    DECLARE CONTINUE HANDLER FOR NOT FOUND
        SET v_id_recuperacion = NULL;

    -- # Declara manejador de errores para excepciones SQL
    DECLARE EXIT HANDLER FOR SQLEXCEPTION

    -- # Ejecuta instrucciones al detectar errores
    BEGIN

        -- # Cancela cambios que la transaccion no confirme
        ROLLBACK;

        -- # Vuelve a enviar el error para informar la excepcion SQL
        RESIGNAL;

    -- # Cierra ejecucion de instrucciones
    END;


    -- # Inicio de transaccion: cambiar la contraseña y marcar el token como usado
    -- # deben ocurrir juntos o ninguno
    START TRANSACTION;

    -- # Buscar una solicitud verificada y aún vigente.
    -- # Exige que el token coincida, que ya este VERIFICADO (codigo bien digitado)
    -- # y que no haya vencido. FOR UPDATE bloquea la fila mientras dura la transaccion.
    SELECT Recover_ID, User_ID
    INTO v_id_recuperacion, v_id_usuario
    FROM RECOVER_PASSWORD
    WHERE Authorization_Token = p_token
      AND Estate = 'VERIFICADO'
      AND Expire_Date > NOW()
    ORDER BY Recover_ID DESC
    LIMIT 1
    FOR UPDATE;


    -- # Si se encontro una solicitud valida, procede con el cambio
    IF v_id_recuperacion IS NOT NULL THEN

        -- # Actualizar la contraseña del usuario.
        -- # Guarda el hash nuevo (nunca la contraseña en texto plano)
        UPDATE USERS
        SET User_Password = p_password_hash
        WHERE User_ID = v_id_usuario;

        -- # Marcar la solicitud como utilizada.
        -- # Con 'UTILIZADO' el mismo token no puede volver a usarse
        UPDATE RECOVER_PASSWORD
        SET Estate = 'UTILIZADO'
        WHERE Recover_ID = v_id_recuperacion;

        COMMIT;

        SELECT 1 AS resultado;

    ELSE

        -- # No habia solicitud valida: no se cambia nada
        ROLLBACK;

        SELECT 0 AS resultado;

    END IF;

END $$

DELIMITER ;
