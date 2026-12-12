-- # Modulo: ambientes | Procedimiento: AMBIENTE_CONSULTAR_QR
-- # Modal de escaneo del instructor.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS AMBIENTE_CONSULTAR_QR;

DELIMITER $$

-- # Busca el ambiente activo asociado al codigo QR leido con la camara.
-- # Parametro: p_qr -> valor del codigo QR escaneado.
-- # Devuelve una fila con los datos del ambiente y de su QR, o vacio si no existe o esta inactivo.
CREATE PROCEDURE AMBIENTE_CONSULTAR_QR(
    IN p_qr VARCHAR(500)
)
BEGIN

    SELECT C.Classroom_ID,
           C.Classroom_Number,
           C.Capacity_Number,
           C.State,
           C.Classroom_Obs,
           Q.qr_id,
           Q.qr,
           Q.qr_name
    FROM CLASSROOMS C

    -- # Une con QRCODE para buscar por el valor del codigo
    INNER JOIN QRCODE Q ON Q.qr_id = C.qr_id
    WHERE Q.qr = p_qr
      AND C.State = 1
    LIMIT 1;

END $$

DELIMITER ;
