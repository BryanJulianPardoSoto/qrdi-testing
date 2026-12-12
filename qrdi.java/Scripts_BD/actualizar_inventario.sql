-- Ejecutar sobre la base de datos existente, despues de seleccionar qrdi.
-- Actualiza los procedimientos de inventario y conserva auditoria, pares y soft delete.
USE qrdi;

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

DROP PROCEDURE IF EXISTS INVENTORY_CONSULTAR;

DELIMITER $$

CREATE PROCEDURE INVENTORY_CONSULTAR()
BEGIN
    SELECT I.Inventory_ID,
           I.User_ID,
           Creador.User_Name AS Created_By_User_Name,
           I.Updated_By_User_ID,
           Editor.User_Name AS Updated_By_User_Name,
           I.Classroom_ID,
           I.Product_ID,
           P.Product_Name,
           P.Product_Type,
           I.Quantity,
           I.Product_Description,
           I.Product_State,
           I.Created_At,
           I.Updated_At
    FROM INVENTORIES AS I
    INNER JOIN PRODUCTS AS P ON P.Product_ID = I.Product_ID
    INNER JOIN USERS AS Creador ON Creador.User_ID = I.User_ID
    LEFT JOIN USERS AS Editor ON Editor.User_ID = I.Updated_By_User_ID
    WHERE I.Is_Active = TRUE
    ORDER BY I.Inventory_ID DESC;
END $$

DELIMITER ;

DROP PROCEDURE IF EXISTS INVENTORY_CONSULTAR_ESPE;

DELIMITER $$

CREATE PROCEDURE INVENTORY_CONSULTAR_ESPE(
    IN p_inventory_id BIGINT UNSIGNED
)
BEGIN
    SELECT I.Inventory_ID,
           I.User_ID,
           Creador.User_Name AS Created_By_User_Name,
           I.Updated_By_User_ID,
           Editor.User_Name AS Updated_By_User_Name,
           I.Classroom_ID,
           I.Product_ID,
           P.Product_Name,
           P.Product_Type,
           I.Quantity,
           I.Product_Description,
           I.Product_State,
           I.Created_At,
           I.Updated_At
    FROM INVENTORIES AS I
    INNER JOIN PRODUCTS AS P ON P.Product_ID = I.Product_ID
    INNER JOIN USERS AS Creador ON Creador.User_ID = I.User_ID
    LEFT JOIN USERS AS Editor ON Editor.User_ID = I.Updated_By_User_ID
    WHERE I.Inventory_ID = p_inventory_id
      AND I.Is_Active = TRUE;
END $$

DELIMITER ;

DROP PROCEDURE IF EXISTS INVENTORY_CONSULTAR_AMBIENTE;

DELIMITER $$

CREATE PROCEDURE INVENTORY_CONSULTAR_AMBIENTE(
    IN p_ambiente_id SMALLINT UNSIGNED
)
BEGIN
    SELECT I.Inventory_ID,
           I.User_ID,
           Creador.User_Name AS Created_By_User_Name,
           I.Updated_By_User_ID,
           Editor.User_Name AS Updated_By_User_Name,
           I.Classroom_ID,
           I.Product_ID,
           P.Product_Name,
           P.Product_Type,
           I.Quantity,
           I.Product_Description,
           I.Product_State,
           I.Created_At,
           I.Updated_At
    FROM INVENTORIES AS I
    INNER JOIN PRODUCTS AS P ON P.Product_ID = I.Product_ID
    INNER JOIN USERS AS Creador ON Creador.User_ID = I.User_ID
    LEFT JOIN USERS AS Editor ON Editor.User_ID = I.Updated_By_User_ID
    WHERE I.Classroom_ID = p_ambiente_id
      AND I.Is_Active = TRUE
    ORDER BY P.Product_Type, P.Product_Name;
END $$

DELIMITER ;

DROP PROCEDURE IF EXISTS INVENTORY_CONSULTAR_PRODUCTO;

DELIMITER $$

CREATE PROCEDURE INVENTORY_CONSULTAR_PRODUCTO(
    IN p_product_id BIGINT UNSIGNED
)
BEGIN
    SELECT I.Inventory_ID,
           I.User_ID,
           Creador.User_Name AS Created_By_User_Name,
           I.Updated_By_User_ID,
           Editor.User_Name AS Updated_By_User_Name,
           I.Classroom_ID,
           I.Product_ID,
           P.Product_Name,
           P.Product_Type,
           I.Quantity,
           I.Product_Description,
           I.Product_State,
           I.Created_At,
           I.Updated_At
    FROM INVENTORIES AS I
    INNER JOIN PRODUCTS AS P ON P.Product_ID = I.Product_ID
    INNER JOIN USERS AS Creador ON Creador.User_ID = I.User_ID
    LEFT JOIN USERS AS Editor ON Editor.User_ID = I.Updated_By_User_ID
    WHERE I.Product_ID = p_product_id
      AND I.Is_Active = TRUE
    ORDER BY I.Classroom_ID;
END $$

DELIMITER ;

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

DROP PROCEDURE IF EXISTS INVENTORY_ELIMINAR;

DELIMITER $$

CREATE PROCEDURE INVENTORY_ELIMINAR(
    IN p_inventory_id BIGINT UNSIGNED,
    IN p_updated_by_user_id SMALLINT UNSIGNED
)
BEGIN
    -- # Evita responder "desactivado exitosamente" cuando no hay nada que desactivar.
    IF NOT EXISTS (
        SELECT 1 FROM INVENTORIES
        WHERE Inventory_ID = p_inventory_id AND Is_Active = TRUE
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El inventario no existe o ya fue eliminado.';
    END IF;

    UPDATE INVENTORIES
    SET Is_Active = FALSE,
        Updated_By_User_ID = p_updated_by_user_id
    WHERE Inventory_ID = p_inventory_id
      AND Is_Active = TRUE;
END $$

DELIMITER ;
