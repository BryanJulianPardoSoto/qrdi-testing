-- # Modulo: inicio_sesion | Procedimiento: VALIDACION_USUARIOS
-- # Validacion de usuarios por correo (login).
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS VALIDACION_USUARIOS;

DELIMITER $$

-- # Busca al usuario por correo para el inicio de sesion.
-- # Parametro: correo -> correo digitado en el formulario de ingreso.
-- # Devuelve: ID, hash de la contraseña y estado de la cuenta (BOOLEAN).
-- # Si el correo no existe no devuelve filas (Java lo interpreta como credenciales invalidas).
-- # La contraseña NO se compara aqui: Java compara lo digitado contra el hash con BCrypt.
CREATE PROCEDURE VALIDACION_USUARIOS(
    IN correo VARCHAR(100)
)
BEGIN

    -- # Columnas que necesita Java para validar el ingreso
    SELECT User_ID, User_Password, User_Estate
    FROM USERS

    -- # Filtra por el correo recibido como parametro
    WHERE Email_Address = correo;

END $$

DELIMITER ;
