-- # Modulo: asignacion_ambientes | Procedimiento: ASIGNACION_REGISTRAR
-- # Paso 1 del flujo: el instructor escanea el QR y acepta el ambiente.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS ASIGNACION_REGISTRAR;

DELIMITER $$

-- # Registra la asignacion de un ambiente a un instructor.
-- # Parametros: p_user_id -> instructor de la sesion; p_qr -> codigo QR leido por la camara.
-- # Se usa el QR (y no el ID del ambiente) para que nadie pueda asignarse un ambiente
-- # sin haber escaneado su codigo.
-- # Devuelve una fila con 'resultado':
-- #   'asignado'               -> se registro la asignacion
-- #   'usuario_no_encontrado'  -> el usuario de la sesion no existe
-- #   'ambiente_no_disponible' -> el QR no corresponde a un ambiente activo
-- #   'ya_asignado'            -> el instructor ya tiene un ambiente sin entregar
-- #   'ambiente_ocupado'       -> otro instructor tiene ese ambiente sin entregar
CREATE PROCEDURE ASIGNACION_REGISTRAR(
    IN p_user_id SMALLINT UNSIGNED,
    IN p_qr VARCHAR(500)
)
BEGIN

    DECLARE v_user_id SMALLINT UNSIGNED DEFAULT NULL;
    DECLARE v_classroom_id SMALLINT UNSIGNED DEFAULT NULL;
    DECLARE v_asignaciones_instructor INT DEFAULT 0;
    DECLARE v_asignaciones_ambiente INT DEFAULT 0;
    DECLARE v_resultado VARCHAR(30);

    -- # Si un SELECT ... INTO no encuentra filas, la variable se queda en NULL en lugar de fallar
    DECLARE CONTINUE HANDLER FOR NOT FOUND BEGIN END;

    -- # Ante cualquier error SQL: deshace los cambios y reenvia el error a Java
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- # Bloquea al instructor (FOR UPDATE) para que dos clics seguidos no creen dos asignaciones
    SELECT User_ID INTO v_user_id
    FROM USERS
    WHERE User_ID = p_user_id
    FOR UPDATE;

    -- # Busca el ambiente activo que corresponde al QR y lo bloquea mientras dura la transaccion
    SELECT C.Classroom_ID INTO v_classroom_id
    FROM CLASSROOMS C
    INNER JOIN QRCODE Q ON Q.qr_id = C.qr_id
    WHERE Q.qr = p_qr
      AND C.STATE = TRUE
    LIMIT 1
    FOR UPDATE;

    -- # Cuenta las asignaciones sin entregar del instructor ('assigned' o 'return_pending')
    SELECT COUNT(*) INTO v_asignaciones_instructor
    FROM INSTRUCTOR_CLASSROOM_ASSIGNMENTS
    WHERE User_ID = p_user_id
      AND Is_Active = TRUE
      AND Assignment_Status IN ('assigned', 'return_pending');

    -- # Cuenta las asignaciones sin entregar del ambiente (de cualquier instructor)
    SELECT COUNT(*) INTO v_asignaciones_ambiente
    FROM INSTRUCTOR_CLASSROOM_ASSIGNMENTS
    WHERE Classroom_ID = v_classroom_id
      AND Is_Active = TRUE
      AND Assignment_Status IN ('assigned', 'return_pending');

    -- # Revisa las condiciones en orden y solo inserta si todas se cumplen
    IF v_user_id IS NULL THEN
        SET v_resultado = 'usuario_no_encontrado';

    ELSEIF v_classroom_id IS NULL THEN
        SET v_resultado = 'ambiente_no_disponible';

    ELSEIF v_asignaciones_instructor > 0 THEN
        SET v_resultado = 'ya_asignado';

    ELSEIF v_asignaciones_ambiente > 0 THEN
        SET v_resultado = 'ambiente_ocupado';

    ELSE
        -- # Cada asignacion es una fila nueva; Created_At guarda la hora de inicio
        INSERT INTO INSTRUCTOR_CLASSROOM_ASSIGNMENTS (User_ID, Classroom_ID, Is_Active, Assignment_Status)
        VALUES (p_user_id, v_classroom_id, TRUE, 'assigned');

        SET v_resultado = 'asignado';
    END IF;

    COMMIT;

    SELECT v_resultado AS resultado;

END $$

DELIMITER ;
