package qrdi.java.models;

import java.sql.CallableStatement;
import java.sql.Connection;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;

// Gestiona el catálogo de productos (tabla PRODUCTS) con los procedimientos PRODUCTS_*.
// Hereda de InventarioModel (extends) la conexión, ejecutar() y textoONull(), así no se repiten.
// ProductosController solo llama a los 3 métodos de esta clase, no a los de inventario.

public class ProductosModel extends InventarioModel {

    // Catálogo completo ordenado por tipo y nombre, para agruparlo en la vista.
    // executeQuery porque PRODUCTS_CONSULTAR devuelve filas.

    public ArrayList<Object[]> consultarProductos() throws SQLException {

        ArrayList<Object[]> productos = new ArrayList<>();

        try (Connection conexion = conectar();
                CallableStatement sentencia = conexion.prepareCall("{CALL PRODUCTS_CONSULTAR()}");
                ResultSet datos = sentencia.executeQuery()) {

            while (datos.next()) {

                productos.add(new Object[] {
                        datos.getLong("Product_ID"),
                        datos.getString("Product_Name"),
                        datos.getString("Product_Type"),
                        datos.getString("Product_Description"),
                        datos.getString("Pair_Group")
                });
            }
        }

        return productos;
    }

    // Agrega un producto al catálogo. Lanza SQLSTATE 45000 si el nombre ya existe.

    public void registrarProducto(String productName, String productType, String productDescription)
            throws SQLException {

        ejecutar("{CALL PRODUCTS_REGISTRAR(?,?,?)}",
                productName, productType, textoONull(productDescription));
    }

    // Modifica nombre, tipo y descripción. Lanza SQLSTATE 45000 si el nombre ya lo usa otro producto.

    public void modificarProducto(long productId, String productName, String productType,
            String productDescription) throws SQLException {

        ejecutar("{CALL PRODUCTS_ACTUALIZAR(?,?,?,?)}",
                productId, productName, productType, textoONull(productDescription));
    }
}
