-- # Modulo: inventario | Procedimiento: INVENTORY_ACTUALIZAR
-- # Actualiza cantidad, descripcion y estado; sincroniza la pareja (Pair_Group).
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.
-- # Fuente: misma version que qrdi.java/Scripts_BD/actualizar_inventario.sql (mantener ambas iguales).

DROP PROCEDURE IF EXISTS INVENTORY_ACTUALIZAR;

DELIMITER $$

-- # Actualiza los datos y deja el creador original sin modificarlo.
CREATE PROCEDURE INVENTORY_ACTUALIZAR(
    IN p_inventory_id BIGINT UNSIGNED,
    IN p_updated_by_user_id SMALLINT UNSIGNED,
    IN p_quantity INT,
    IN p_product_description VARCHAR(1000),
    IN p_product_state ENUM('Buen estado', 'Mal estado')
)
BEGIN
    DECLARE v_ambiente SMALLINT UNSIGNED DEFAULT NULL;
    DECLARE v_product BIGINT UNSIGNED DEFAULT NULL;
    DECLARE v_pair_group VARCHAR(30) DEFAULT NULL;

    SELECT I.Classroom_ID, I.Product_ID, P.Pair_Group
    INTO v_ambiente, v_product, v_pair_group
    FROM INVENTORIES AS I
    INNER JOIN PRODUCTS AS P ON P.Product_ID = I.Product_ID
    WHERE I.Inventory_ID = p_inventory_id
      AND I.Is_Active = TRUE;

    -- # Si no se encontro (no existe o ya fue eliminado), se avisa en vez de responder "exitosamente".
    IF v_product IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El inventario no existe o fue eliminado.';
    END IF;

    UPDATE INVENTORIES
    SET Updated_By_User_ID = p_updated_by_user_id,
        Quantity = p_quantity,
        Product_Description = p_product_description,
        Product_State = p_product_state
    WHERE Inventory_ID = p_inventory_id
      AND Is_Active = TRUE;

    IF v_pair_group IS NOT NULL THEN
        UPDATE INVENTORIES AS I
        INNER JOIN PRODUCTS AS P ON P.Product_ID = I.Product_ID
        SET I.Quantity = p_quantity,
            I.Updated_By_User_ID = p_updated_by_user_id
        WHERE I.Classroom_ID = v_ambiente
          AND I.Is_Active = TRUE
          AND P.Pair_Group = v_pair_group
          AND I.Product_ID <> v_product;
    END IF;
END $$

DELIMITER ;
