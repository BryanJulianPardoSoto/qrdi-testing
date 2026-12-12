-- # 2026-11-22 | Amplia INVENTORIES.Product_Description a VARCHAR(1000).
-- # Ejecutar sobre la base existente. Idempotente.
-- # Despues, reinstalar los procedimientos de 02_procedimientos/inventario/.

ALTER TABLE INVENTORIES MODIFY COLUMN Product_Description VARCHAR(1000) NULL;
