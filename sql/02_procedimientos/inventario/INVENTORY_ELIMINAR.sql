-- # Modulo: inventario | Procedimiento: INVENTORY_ELIMINAR
-- # Desactivacion logica de un inventario.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.
-- # Fuente: misma version que qrdi.java/Scripts_BD/actualizar_inventario.sql (mantener ambas iguales).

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
