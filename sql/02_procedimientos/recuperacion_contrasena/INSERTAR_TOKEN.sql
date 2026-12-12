-- # Modulo: recuperacion_contrasena | Procedimiento: INSERTAR_TOKEN
-- # Paso 1: registra el codigo de recuperacion.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS INSERTAR_TOKEN;

DELIMITER $$

-- # Genera una nueva solicitud de recuperacion con su codigo de 6 digitos.
-- # Parametros: p_user_id -> usuario que recupera; p_recovery_code -> codigo enviado por correo;
-- # p_fecha_expiracion -> fecha limite del codigo (Java la calcula como ahora + 5 minutos).
-- # Se hace en una transaccion para que o se haga todo o no se haga nada:
-- # invalidar las solicitudes viejas e insertar la nueva.
CREATE PROCEDURE INSERTAR_TOKEN(
    IN p_user_id INT,
    IN p_recovery_code VARCHAR(6),
    IN p_fecha_expiracion DATETIME
)
BEGIN

    -- # Declara variable local para almacenar id de usuario
    DECLARE v_user_id SMALLINT UNSIGNED;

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


    -- # Inicio de transaccion
    START TRANSACTION;

    -- # Consulta tabla USERS, valida id con el parametro y bloquea el registro
    -- # para evitar modificaciones mientras la transaccion siga activa
    -- # (v_user_id solo recibe el resultado; lo importante aqui es el bloqueo FOR UPDATE,
    -- # que evita solicitudes simultaneas del mismo usuario)
    SELECT User_ID INTO v_user_id
    FROM USERS
    WHERE User_ID = p_user_id
    FOR UPDATE;

    -- # Modificacion de registros en tabla RECOVER_PASSWORD, cambia el estado a 'INVALIDADO' y
    -- # valida id de usuario con el parametro y el estado lo modifica si contiene 'PENDIENTE', 'VERIFICADO'
    -- # (asi solo queda un codigo vigente por usuario: el mas reciente)
    UPDATE RECOVER_PASSWORD
    SET Estate = 'INVALIDADO'
    WHERE User_ID = p_user_id
      AND Estate IN ('PENDIENTE', 'VERIFICADO');

    -- # Añade un nuevo registro
    -- # (nace en estado 'PENDIENTE' hasta que el usuario digite bien el codigo)
    INSERT INTO RECOVER_PASSWORD (User_ID, Recover_Code, Estate, Expire_Date)
    VALUES (p_user_id, p_recovery_code, 'PENDIENTE', p_fecha_expiracion);

    -- # Confirmacion de la transaccion
    COMMIT;

END $$

DELIMITER ;
