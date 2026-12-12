-- # Modulo: inicio_sesion | Procedimiento: CONSULTAR_ROL
-- # Lista los roles de un usuario.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS CONSULTAR_ROL;

DELIMITER $$

-- # Lista todos los roles de un usuario.
-- # Parametro: user_Id -> usuario ya validado.
-- # Devuelve: ID y nombre de cada rol. Java usa la cantidad de filas para decidir
-- # si entra directo (1 rol) o si muestra el selector de roles (varios).
CREATE PROCEDURE CONSULTAR_ROL(
    IN user_Id SMALLINT UNSIGNED
)
BEGIN

    SELECT R.Rol_ID, R.Rol_name
    FROM USER_ROLES UR

    -- # Une con ROLES para obtener el nombre de cada rol asignado
    JOIN ROLES R ON UR.Rol_ID = R.Rol_ID
    WHERE UR.User_ID = user_Id

    -- # Orden fijo por ID para que el selector siempre muestre los roles igual
    ORDER BY R.Rol_ID;

END $$

DELIMITER ;
