-- # Modulo: asignacion_ambientes | Procedimiento: ASIGNACION_LISTAR
-- # Vista "Ambientes asignados" de recepcion.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS ASIGNACION_LISTAR;

DELIMITER $$

-- # Lista los ambientes que estan sin entregar: en clase ('assigned') y
-- # esperando visto bueno ('return_pending').
-- # Sin parametros. Primero aparecen las entregas pendientes, luego las mas antiguas.
-- # Las fechas se devuelven ya formateadas para mostrarlas tal cual en la vista.
CREATE PROCEDURE ASIGNACION_LISTAR()
BEGIN

    SELECT A.Assignment_ID,
           A.Assignment_Status,
           DATE_FORMAT(A.Created_At, '%Y-%m-%d %H:%i') AS Assigned_At,
           DATE_FORMAT(A.Return_Requested_At, '%Y-%m-%d %H:%i') AS Return_Requested_At,
           A.Return_Observation,
           C.Classroom_Number,
           U.User_Name
    FROM INSTRUCTOR_CLASSROOM_ASSIGNMENTS A

    -- # Une con CLASSROOMS para el numero del ambiente y con USERS para el nombre del instructor
    INNER JOIN CLASSROOMS C ON C.Classroom_ID = A.Classroom_ID
    INNER JOIN USERS U ON U.User_ID = A.User_ID
    WHERE A.Is_Active = TRUE
      AND A.Assignment_Status IN ('assigned', 'return_pending')

    -- # (Assignment_Status = 'return_pending') vale 1 o 0; DESC deja las entregas pendientes arriba
    ORDER BY (A.Assignment_Status = 'return_pending') DESC,
             A.Assignment_ID ASC;

END $$

DELIMITER ;
