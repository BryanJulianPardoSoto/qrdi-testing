-- # Modulo: inventario | Procedimiento: PRODUCTS_REGISTRAR
-- # Agrega un producto al catalogo.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.
-- # Fuente: misma version que qrdi.java/Scripts_BD/actualizar_productos.sql (mantener ambas iguales).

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
