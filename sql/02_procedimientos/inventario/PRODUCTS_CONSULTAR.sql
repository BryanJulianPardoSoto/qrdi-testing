-- # Modulo: inventario | Procedimiento: PRODUCTS_CONSULTAR
-- # Lista el catalogo de productos.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.
-- # Fuente: misma version que qrdi.java/Scripts_BD/actualizar_productos.sql (mantener ambas iguales).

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
