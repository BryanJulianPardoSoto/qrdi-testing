-- # Modulo: recuperacion_contrasena | Procedimiento: RECOVER_PASSWORD_SEARCH_USER
-- # Paso 1: busca la cuenta por correo.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS RECOVER_PASSWORD_SEARCH_USER;

DELIMITER $$

-- # Primer paso de la recuperacion: busca la cuenta asociada al correo digitado.
-- # Parametro: email -> correo que el usuario escribio para recuperar la contraseña.
-- # Devuelve: ID, correo y nombre (el nombre se usa en el saludo del correo con el codigo).
-- # Si no existe devuelve vacio y Java responde sin enviar nada.
CREATE PROCEDURE RECOVER_PASSWORD_SEARCH_USER(
    IN email VARCHAR(150)
)
BEGIN

    SELECT User_ID, Email_Address, User_Name
    FROM USERS

    -- # LIMIT 1 asegura una sola fila aunque hubiera correos repetidos
    WHERE Email_Address = email
    LIMIT 1;

END $$

DELIMITER ;
