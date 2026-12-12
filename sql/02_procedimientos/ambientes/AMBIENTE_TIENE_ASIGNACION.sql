-- # Modulo: ambientes | Procedimiento: AMBIENTE_TIENE_ASIGNACION
-- # Validacion previa al escaneo del instructor.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS AMBIENTE_TIENE_ASIGNACION;

DELIMITER $$

-- # Cuenta los ambientes que el instructor tiene sin entregar.
-- # Parametro: p_user_id -> instructor de la sesion.
-- # Cuenta 'assigned' (en clase) y 'return_pending' (esperando visto bueno de recepcion):
-- # mientras recepcion no acepte la entrega, el instructor no puede escanear otro ambiente.
-- # Devuelve siempre una fila con la columna 'total'.
CREATE PROCEDURE AMBIENTE_TIENE_ASIGNACION(
    IN p_user_id SMALLINT UNSIGNED
)
BEGIN

    SELECT COUNT(*) AS total
    FROM INSTRUCTOR_CLASSROOM_ASSIGNMENTS
    WHERE User_ID = p_user_id
      AND Is_Active = TRUE
      AND Assignment_Status IN ('assigned', 'return_pending');

END $$

DELIMITER ;
