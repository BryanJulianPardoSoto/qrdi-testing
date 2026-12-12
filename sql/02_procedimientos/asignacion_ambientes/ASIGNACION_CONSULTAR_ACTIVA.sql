-- # Modulo: asignacion_ambientes | Procedimiento: ASIGNACION_CONSULTAR_ACTIVA
-- # Pestana "Mi ambiente" del instructor.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS ASIGNACION_CONSULTAR_ACTIVA;

DELIMITER $$

-- # Consulta el ambiente que el instructor tiene sin entregar.
-- # Parametro: p_user_id -> instructor de la sesion.
-- # Devuelve una fila con los datos de la asignacion y del ambiente, o vacio si no tiene ninguno.
-- # Assignment_Status puede ser 'assigned' (en clase) o 'return_pending' (esperando visto bueno).
-- # Las fechas se devuelven ya formateadas para mostrarlas tal cual en la vista.
CREATE PROCEDURE ASIGNACION_CONSULTAR_ACTIVA(
    IN p_user_id SMALLINT UNSIGNED
)
BEGIN

    SELECT A.Assignment_ID,
           A.Assignment_Status,
           DATE_FORMAT(A.Created_At, '%Y-%m-%d %H:%i') AS Assigned_At,
           DATE_FORMAT(A.Return_Requested_At, '%Y-%m-%d %H:%i') AS Return_Requested_At,
           A.Return_Observation,
           C.Classroom_ID,
           C.Classroom_Number,
           C.Capacity_Number,
           C.Classroom_Obs
    FROM INSTRUCTOR_CLASSROOM_ASSIGNMENTS A

    -- # Une con CLASSROOMS para mostrar el numero y la capacidad del ambiente
    INNER JOIN CLASSROOMS C ON C.Classroom_ID = A.Classroom_ID
    WHERE A.User_ID = p_user_id
      AND A.Is_Active = TRUE
      AND A.Assignment_Status IN ('assigned', 'return_pending')

    -- # Por seguridad toma solo la mas reciente
    ORDER BY A.Assignment_ID DESC
    LIMIT 1;

END $$

DELIMITER ;
