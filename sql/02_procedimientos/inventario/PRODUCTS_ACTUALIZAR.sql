-- # Modulo: inventario | Procedimiento: PRODUCTS_ACTUALIZAR
-- # Modifica un producto del catalogo.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.
-- # Fuente: misma version que qrdi.java/Scripts_BD/actualizar_productos.sql (mantener ambas iguales).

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
