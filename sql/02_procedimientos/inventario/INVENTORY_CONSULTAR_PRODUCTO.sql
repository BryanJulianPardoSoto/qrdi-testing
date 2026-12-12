-- # Modulo: inventario | Procedimiento: INVENTORY_CONSULTAR_PRODUCTO
-- # Lista en que ambientes esta un producto del catalogo.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.
-- # Fuente: misma version que qrdi.java/Scripts_BD/actualizar_inventario.sql (mantener ambas iguales).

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
