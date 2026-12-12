-- # Modulo: inicio_sesion | Procedimiento: SELECCION_ROL
-- # Confirma que el usuario tiene el rol elegido.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS SELECCION_ROL;

DELIMITER $$

-- # Confirma que el usuario realmente tiene asignado el rol que eligio.
-- # Parametros: userId -> usuario que inicio sesion; rolId -> rol elegido en el <select>.
-- # Devuelve: una fila (ID y nombre del rol) si la pareja usuario-rol existe en USER_ROLES;
-- # si no existe devuelve vacio, asi nadie puede entrar con un rol que no le pertenece.
CREATE PROCEDURE SELECCION_ROL(
    IN userId SMALLINT UNSIGNED,
    IN rolId SMALLINT UNSIGNED
)
BEGIN

    SELECT R.Rol_ID, R.Rol_name

    -- # USER_ROLES es la tabla intermedia usuario-rol (relacion muchos a muchos)
    FROM USER_ROLES UR

    -- # Une con ROLES para traer tambien el nombre del rol
    JOIN ROLES R ON UR.Rol_ID = R.Rol_ID

    -- # Solo el usuario indicado y solo el rol indicado
    WHERE UR.User_ID = userId
      AND UR.Rol_ID = rolId;

END $$

DELIMITER ;
