-- # Modulo: recuperacion_contrasena | Procedimiento: VERIFICAR_CODIGO
-- # Paso 2: verifica el codigo y guarda el token.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS VERIFICAR_CODIGO;

DELIMITER $$

-- # Segundo paso: revisa si el codigo digitado es el correcto y esta vigente.
-- # Parametros: p_correo -> correo del usuario; p_codigo -> codigo que digito;
-- # p_token -> token de autorizacion generado por la aplicacion, que se guarda si el codigo es correcto
-- # y que luego se exige para cambiar la contraseña.
-- # Devuelve una fila con 'resultado': 1 = codigo correcto, 0 = incorrecto, vencido o sin solicitud.
-- # Cada intento fallido suma 1; al llegar a 5 la solicitud se invalida.
CREATE PROCEDURE VERIFICAR_CODIGO(
    IN p_correo VARCHAR(100),
    IN p_codigo VARCHAR(255),
    IN p_token VARCHAR(255)
)
BEGIN

    -- # ID de la solicitud de recuperacion encontrada (NULL si no hay ninguna valida)
    DECLARE v_id_recuperacion INT DEFAULT NULL;

    -- # Codigo guardado en la base de datos para esa solicitud
    DECLARE v_codigo VARCHAR(255);

    -- # Si el SELECT ... INTO no encuentra filas, deja el ID en NULL en lugar de fallar
    -- # (mas abajo eso se traduce en resultado = 0)
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_id_recuperacion = NULL;

    -- # Ante cualquier error SQL: deshace los cambios y reenvia el error a Java
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;


    START TRANSACTION;

    -- # Busca la solicitud mas reciente del correo que siga PENDIENTE y no haya vencido.
    -- # FOR UPDATE bloquea la fila para que dos verificaciones simultaneas no choquen.
    SELECT rp.Recover_ID, rp.Recover_Code INTO v_id_recuperacion, v_codigo
    FROM RECOVER_PASSWORD rp
    INNER JOIN USERS u ON u.User_ID = rp.User_ID
    WHERE u.Email_Address = p_correo
      AND rp.Estate = 'PENDIENTE'
      AND rp.Expire_Date > NOW()
    ORDER BY rp.Recover_ID DESC
    LIMIT 1
    FOR UPDATE;


    -- # Caso exitoso: existe la solicitud y el codigo coincide.
    -- # BINARY compara exactamente (sin ignorar mayusculas/minusculas).
    IF v_id_recuperacion IS NOT NULL AND BINARY v_codigo = BINARY p_codigo THEN

        -- # Guarda el token y marca la solicitud como VERIFICADO
        UPDATE RECOVER_PASSWORD
        SET Authorization_Token = p_token,
            Estate = 'VERIFICADO'
        WHERE Recover_ID = v_id_recuperacion;

        COMMIT;

        SELECT 1 AS resultado;

    ELSE

        -- # Caso fallido: si habia solicitud valida, el codigo estaba mal, asi que cuenta el intento
        IF v_id_recuperacion IS NOT NULL THEN

            -- # Si este intento es el quinto (Intentos + 1 >= 5) pasa a INVALIDADO;
            -- # se usa Intentos + 1 porque en el UPDATE Intentos todavia tiene el valor anterior
            -- # cuando se evalua el Estate. Luego suma el intento.
            UPDATE RECOVER_PASSWORD
            SET Estate = IF(Intentos + 1 >= 5, 'INVALIDADO', Estate),
                Intentos = Intentos + 1
            WHERE Recover_ID = v_id_recuperacion;

        END IF;

        -- # Se confirma igualmente para que el intento fallido quede guardado
        COMMIT;

        SELECT 0 AS resultado;

    END IF;

END $$

DELIMITER ;
