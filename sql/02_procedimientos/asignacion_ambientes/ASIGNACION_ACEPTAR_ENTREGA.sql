-- # Modulo: asignacion_ambientes | Procedimiento: ASIGNACION_ACEPTAR_ENTREGA
-- # Paso 3 del flujo: recepcion da el visto bueno a la entrega del ambiente.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS ASIGNACION_ACEPTAR_ENTREGA;

DELIMITER $$

-- # Cierra la asignacion: pasa a 'completed', se desactiva y guarda quien dio el visto bueno.
-- # Desde este momento el ambiente queda libre y el instructor puede escanear otro.
-- # Parametros: p_assignment_id -> asignacion a cerrar;
-- # p_recepcion_user_id -> usuario de recepcion que da el visto bueno.
-- # Devuelve una fila con 'resultado': 1 = entrega aceptada,
-- # 0 = la asignacion no existe o el instructor aun no ha terminado la clase.
CREATE PROCEDURE ASIGNACION_ACEPTAR_ENTREGA(
    IN p_assignment_id INT UNSIGNED,
    IN p_recepcion_user_id SMALLINT UNSIGNED
)
BEGIN

    -- # Solo se aceptan entregas que el instructor ya envio ('return_pending')
    UPDATE INSTRUCTOR_CLASSROOM_ASSIGNMENTS
    SET Assignment_Status = 'completed',
        Is_Active = FALSE,
        Completed_At = NOW(),
        Received_By_User_ID = p_recepcion_user_id
    WHERE Assignment_ID = p_assignment_id
      AND Is_Active = TRUE
      AND Assignment_Status = 'return_pending';

    -- # ROW_COUNT() devuelve cuantas filas cambio el UPDATE anterior (1 o 0)
    SELECT ROW_COUNT() AS resultado;

END $$

DELIMITER ;
