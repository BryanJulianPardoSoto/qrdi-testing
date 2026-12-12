-- # Modulo: ambientes | Procedimiento: AMBIENTE_CONSULTAR_INVENTARIO
-- # Inventario que se muestra en la modal antes de confirmar la asignacion.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS AMBIENTE_CONSULTAR_INVENTARIO;

DELIMITER $$

-- # Lista los productos activos de un ambiente, ordenados por nombre.
-- # Parametro: p_classroom_id -> ambiente encontrado por AMBIENTE_CONSULTAR_QR.
CREATE PROCEDURE AMBIENTE_CONSULTAR_INVENTARIO(
    IN p_classroom_id SMALLINT UNSIGNED
)
BEGIN

    SELECT I.Inventory_ID,
           P.Product_Name,
           I.Quantity,
           I.Product_State
    FROM INVENTORIES I

    -- # El nombre del producto esta en el catalogo PRODUCTS; INVENTORIES solo guarda Product_ID
    INNER JOIN PRODUCTS P ON P.Product_ID = I.Product_ID
    WHERE I.Classroom_ID = p_classroom_id
      AND I.Is_Active = TRUE
    ORDER BY P.Product_Name ASC;

END $$

DELIMITER ;
