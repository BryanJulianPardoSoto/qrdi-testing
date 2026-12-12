-- # Modulo: asignacion_ambientes | Procedimiento: ASIGNACION_LISTAR_ACEPTADAS
-- # Vista "Ambientes asignados" de recepcion: historial de entregas aceptadas.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS ASIGNACION_LISTAR_ACEPTADAS;

DELIMITER $$

-- # Lista las asignaciones que recepcion ya acepto ('completed').
-- # Parametros (NULL = sin filtro): p_classroom_number -> numero exacto del ambiente;
-- # p_instructor -> parte del nombre del instructor (coincidencia parcial con LIKE).
-- # Primero aparecen las aceptadas mas recientes. Las fechas se devuelven ya formateadas.
CREATE PROCEDURE ASIGNACION_LISTAR_ACEPTADAS(
    IN p_classroom_number INT,
    IN p_instructor VARCHAR(255)
)
BEGIN

    SELECT A.Assignment_ID,
           DATE_FORMAT(A.Created_At, '%Y-%m-%d %H:%i') AS Assigned_At,
           DATE_FORMAT(A.Return_Requested_At, '%Y-%m-%d %H:%i') AS Return_Requested_At,
           DATE_FORMAT(A.Completed_At, '%Y-%m-%d %H:%i') AS Completed_At,
           A.Return_Observation,
           C.Classroom_Number,
           U.User_Name AS Instructor_Name,
           R.User_Name AS Received_By_Name
    FROM INSTRUCTOR_CLASSROOM_ASSIGNMENTS A

    -- # Une con CLASSROOMS para el numero del ambiente y con USERS para el nombre del instructor
    INNER JOIN CLASSROOMS C ON C.Classroom_ID = A.Classroom_ID
    INNER JOIN USERS U ON U.User_ID = A.User_ID

    -- # LEFT JOIN: si el usuario de recepcion se elimino, Received_By_User_ID queda en NULL
    LEFT JOIN USERS R ON R.User_ID = A.Received_By_User_ID
    WHERE A.Assignment_Status = 'completed'
      AND (p_classroom_number IS NULL OR C.Classroom_Number = p_classroom_number)
      AND (p_instructor IS NULL OR U.User_Name LIKE CONCAT('%', p_instructor, '%'))
    ORDER BY A.Completed_At DESC,
             A.Assignment_ID DESC;

END $$

DELIMITER ;
