-- # Modulo: administrador_predeterminado | Procedimiento: REVISION_USUARIOS
-- # Cuenta los usuarios registrados.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS REVISION_USUARIOS;

DELIMITER $$

-- # Cuenta cuantos usuarios hay registrados.
-- # Sin parametros. Devuelve una sola fila con un numero.
-- # Java lo usa (tablaUsuariosVacia) para saber si la tabla esta vacia y, en ese caso,
-- # crear el administrador predeterminado.
CREATE PROCEDURE REVISION_USUARIOS()
BEGIN

    SELECT COUNT(*) FROM USERS;

END $$

DELIMITER ;
