-- # Modulo: asignacion_ambientes | Procedimiento: ASIGNACION_TERMINAR
-- # Paso 2 del flujo: el instructor termina la clase y entrega el ambiente.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS ASIGNACION_TERMINAR;

DELIMITER $$

-- # Marca la asignacion en clase del instructor como 'return_pending' (esperando visto bueno).
-- # Parametros: p_user_id -> instructor de la sesion;
-- # p_observacion -> nota corta para recepcion (puede ser NULL).
-- # El ambiente sigue ocupado hasta que recepcion de el visto bueno (ASIGNACION_ACEPTAR_ENTREGA).
-- # Devuelve una fila con 'resultado': 1 = entrega registrada, 0 = no tenia un ambiente en clase.
CREATE PROCEDURE ASIGNACION_TERMINAR(
    IN p_user_id SMALLINT UNSIGNED,
    IN p_observacion VARCHAR(500)
)
BEGIN

    -- # Solo cambia la asignacion que esta en clase; si ya estaba entregada no hace nada
    UPDATE INSTRUCTOR_CLASSROOM_ASSIGNMENTS
    SET Assignment_Status = 'return_pending',
        Return_Requested_At = NOW(),
        Return_Observation = p_observacion
    WHERE User_ID = p_user_id
      AND Is_Active = TRUE
      AND Assignment_Status = 'assigned';

    -- # ROW_COUNT() devuelve cuantas filas cambio el UPDATE anterior (1 o 0)
    SELECT ROW_COUNT() AS resultado;

END $$

DELIMITER ;
