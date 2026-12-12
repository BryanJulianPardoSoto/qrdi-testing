-- Ejecutar sobre la base de datos existente, despues de seleccionar qrdi.
-- Crea o reemplaza los procedimientos de gestion del catalogo de productos.
USE qrdi;

DROP PROCEDURE IF EXISTS PRODUCTS_CONSULTAR;

DELIMITER $$

-- # Lista todo el catalogo de productos ordenado por tipo y nombre.
CREATE PROCEDURE PRODUCTS_CONSULTAR()
BEGIN
    SELECT Product_ID,
           Product_Name,
           Product_Type,
           Product_Description,
           Pair_Group
    FROM PRODUCTS
    ORDER BY Product_Type, Product_Name;
END $$

DELIMITER ;

DROP PROCEDURE IF EXISTS PRODUCTS_REGISTRAR;

DELIMITER $$

-- # Agrega un producto al catalogo.
CREATE PROCEDURE PRODUCTS_REGISTRAR(
    IN p_product_name VARCHAR(50),
    IN p_product_type VARCHAR(30),
    IN p_product_description VARCHAR(80)
)
BEGIN
    IF EXISTS (
        SELECT 1 FROM PRODUCTS
        WHERE Product_Name = p_product_name
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Ya existe un producto con ese nombre.';
    END IF;

    INSERT INTO PRODUCTS (Product_Name, Product_Type, Product_Description)
    VALUES (p_product_name, p_product_type, p_product_description);
END $$

DELIMITER ;

DROP PROCEDURE IF EXISTS PRODUCTS_ACTUALIZAR;

DELIMITER $$

-- # Modifica nombre, tipo y descripcion de un producto del catalogo.
CREATE PROCEDURE PRODUCTS_ACTUALIZAR(
    IN p_product_id BIGINT UNSIGNED,
    IN p_product_name VARCHAR(50),
    IN p_product_type VARCHAR(30),
    IN p_product_description VARCHAR(80)
)
BEGIN
    IF EXISTS (
        SELECT 1 FROM PRODUCTS
        WHERE Product_Name = p_product_name
          AND Product_ID <> p_product_id
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Ya existe un producto con ese nombre.';
    END IF;

    UPDATE PRODUCTS
    SET Product_Name = p_product_name,
        Product_Type = p_product_type,
        Product_Description = p_product_description
    WHERE Product_ID = p_product_id;
END $$

DELIMITER ;
