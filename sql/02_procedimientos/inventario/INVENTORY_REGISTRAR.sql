-- # Modulo: inventario | Procedimiento: INVENTORY_REGISTRAR
-- # Registra un producto del catalogo en un ambiente (o reactiva el registro desactivado).
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.
-- # Fuente: misma version que qrdi.java/Scripts_BD/actualizar_inventario.sql (mantener ambas iguales).

DROP PROCEDURE IF EXISTS INVENTORY_REGISTRAR;

DELIMITER $$

-- # Registra un producto del catalogo en un ambiente.
-- # Solo acepta ambientes activos y no permite repetir un producto activo en el mismo ambiente.
CREATE PROCEDURE INVENTORY_REGISTRAR(
    IN p_user_id SMALLINT UNSIGNED,
    IN p_ambiente_id SMALLINT UNSIGNED,
    IN p_product_id BIGINT UNSIGNED,
    IN p_quantity INT,
    IN p_product_description VARCHAR(1000),
    IN p_product_state ENUM('Buen estado', 'Mal estado')
)
BEGIN
    DECLARE v_inventory_id BIGINT UNSIGNED DEFAULT NULL;
    DECLARE v_activo BOOLEAN DEFAULT NULL;
    DECLARE v_pair_group VARCHAR(30) DEFAULT NULL;
    DECLARE v_cantidad_pareja INT DEFAULT NULL;

    IF NOT EXISTS (
        SELECT 1 FROM CLASSROOMS
        WHERE Classroom_ID = p_ambiente_id AND STATE = TRUE
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El ambiente no existe o esta inactivo.';
    END IF;

    SELECT Pair_Group INTO v_pair_group
    FROM PRODUCTS
    WHERE Product_ID = p_product_id;

    IF v_pair_group IS NOT NULL THEN
        SELECT I.Quantity INTO v_cantidad_pareja
        FROM INVENTORIES AS I
        INNER JOIN PRODUCTS AS P ON P.Product_ID = I.Product_ID
        WHERE I.Classroom_ID = p_ambiente_id
          AND I.Is_Active = TRUE
          AND P.Pair_Group = v_pair_group
          AND I.Product_ID <> p_product_id
        LIMIT 1;

        IF v_cantidad_pareja IS NOT NULL AND v_cantidad_pareja <> p_quantity THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Este producto debe tener la misma cantidad que su pareja en el ambiente.';
        END IF;
    END IF;

    SELECT Inventory_ID, Is_Active INTO v_inventory_id, v_activo
    FROM INVENTORIES
    WHERE Classroom_ID = p_ambiente_id
      AND Product_ID = p_product_id
    LIMIT 1;

    IF v_inventory_id IS NULL THEN
        INSERT INTO INVENTORIES (
            User_ID, Updated_By_User_ID, Classroom_ID, Product_ID,
            Quantity, Product_Description, Product_State
        )
        VALUES (
            p_user_id, NULL, p_ambiente_id, p_product_id,
            p_quantity, p_product_description, p_product_state
        );
    ELSEIF v_activo = FALSE THEN
        UPDATE INVENTORIES
        SET Is_Active = TRUE,
            Updated_By_User_ID = p_user_id,
            Quantity = p_quantity,
            Product_Description = p_product_description,
            Product_State = p_product_state
        WHERE Inventory_ID = v_inventory_id;
    ELSE
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Ese producto ya esta registrado en el ambiente.';
    END IF;
END $$

DELIMITER ;
