-- # Modulo: administrador_predeterminado | Procedimiento: INSERTAR_ADMINISTRADOR
-- # Asigna el rol Administrador a un usuario.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS INSERTAR_ADMINISTRADOR;

DELIMITER $$

-- # Asigna el rol de administrador a un usuario.
-- # Parametro: user_Id -> usuario que recibira el rol.
-- # No devuelve datos, solo inserta. Lo llama AGREGAR_ADMIN justo despues de crear al usuario.
CREATE PROCEDURE INSERTAR_ADMINISTRADOR(
    IN user_Id SMALLINT UNSIGNED
)
BEGIN

    -- # El 1 es el ID fijo del rol Administrador en la tabla ROLES
    INSERT INTO USER_ROLES (User_ID, Rol_ID)
    VALUES (user_Id, 1);

END $$

DELIMITER ;
