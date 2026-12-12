package qrdi.java.models;

import java.sql.CallableStatement;
import java.sql.Connection;
import java.sql.DriverManager;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;

// Gestiona el inventario por ambiente (tabla INVENTORIES) con los procedimientos INVENTORY_*.
// También tiene la conexión y los métodos de apoyo (protected) que reutiliza ProductosModel,
// que hereda de esta clase (extends) porque el catálogo es parte del módulo de inventario.
// El registro de inventario NO está aquí: lo hace Laravel (InventarioController.php).
//
// Los métodos no atrapan SQLException: la lanzan (throws) para que el controlador decida
// qué mensaje y qué código HTTP responder.

public class InventarioModel {

    private String url;
    private String usuarioBd;
    private String claveBd;

    // Conexión (la hereda ProductosModel)

    // Recibe desde el controlador los datos de conexión de application.properties.

    public void configurarConexion(String url, String usuarioBd, String claveBd) {

        this.url = url;
        this.usuarioBd = usuarioBd;
        this.claveBd = claveBd;
    }

    // Abre una conexión nueva con los parámetros configurados.
    // protected: la usan esta clase y ProductosModel, pero no los controladores.

    protected Connection conectar() throws SQLException {

        return DriverManager.getConnection(url, usuarioBd, claveBd);
    }

    // Consultas (executeQuery: los procedimientos devuelven filas)

    // Todos los inventarios activos, del más reciente al más antiguo.

    public ArrayList<Object[]> consultarInventario() throws SQLException {

        return consultarInventarios("{CALL INVENTORY_CONSULTAR()}");
    }

    // Un inventario por su ID. La lista queda vacía si no existe o está desactivado.

    public ArrayList<Object[]> consultarInventarioEspecifico(long inventoryId) throws SQLException {

        return consultarInventarios("{CALL INVENTORY_CONSULTAR_ESPE(?)}", inventoryId);
    }

    // Los productos activos de un ambiente (Classroom_ID).

    public ArrayList<Object[]> consultarInventarioPorAmbiente(int ambienteId) throws SQLException {

        return consultarInventarios("{CALL INVENTORY_CONSULTAR_AMBIENTE(?)}", ambienteId);
    }

    // Los ambientes en los que está registrado un producto del catálogo.

    public ArrayList<Object[]> consultarInventarioPorProducto(long productId) throws SQLException {

        return consultarInventarios("{CALL INVENTORY_CONSULTAR_PRODUCTO(?)}", productId);
    }

    // Ambientes (ID y número) para la lista de sugerencias del campo "N° de ambiente".

    public ArrayList<Object[]> consultarAmbientes() throws SQLException {

        ArrayList<Object[]> ambientes = new ArrayList<>();
        String sql = "SELECT Classroom_ID, Classroom_Number FROM CLASSROOMS ORDER BY Classroom_Number";

        try (Connection conexion = conectar();
                PreparedStatement sentencia = conexion.prepareStatement(sql);
                ResultSet datos = sentencia.executeQuery()) {

            while (datos.next()) {

                ambientes.add(new Object[] {
                        datos.getInt("Classroom_ID"),
                        datos.getInt("Classroom_Number")
                });
            }
        }

        return ambientes;
    }

    // Escrituras (executeUpdate: los procedimientos no devuelven filas)

    // Actualiza cantidad, descripción y estado. El ambiente y el producto no se cambian.
    // INVENTORY_ACTUALIZAR también iguala la cantidad de la pareja (Portátil/Cargador)
    // y lanza SQLSTATE 45000 si el inventario no existe o fue eliminado.

    public void modificarInventario(long inventoryId, int editorId, int quantity,
            String productDescription, String productState) throws SQLException {

        ejecutar("{CALL INVENTORY_ACTUALIZAR(?,?,?,?,?)}",
                inventoryId, editorId, quantity, textoONull(productDescription), productState);
    }

    // Desactivación lógica (Is_Active = FALSE): la fila no se borra de la base de datos.
    // Lanza SQLSTATE 45000 si el inventario no existe o ya fue eliminado.

    public void eliminarInventario(long inventoryId, int editorId) throws SQLException {

        ejecutar("{CALL INVENTORY_ELIMINAR(?,?)}", inventoryId, editorId);
    }

    // Apoyo (ejecutar, asignarParametros y textoONull los hereda ProductosModel)

    // Ejecuta un procedimiento que solo modifica datos (INSERT/UPDATE), por eso usa executeUpdate.

    protected void ejecutar(String llamada, Object... parametros) throws SQLException {

        try (Connection conexion = conectar();
                CallableStatement sentencia = conexion.prepareCall(llamada)) {

            asignarParametros(sentencia, parametros);
            sentencia.executeUpdate();
        }
    }

    // Asigna los parámetros en orden: el primero al ?1, el segundo al ?2, etc.
    // setObject acepta int, long o String. Usar ? en vez de concatenar texto evita la inyección SQL.

    protected void asignarParametros(CallableStatement sentencia, Object... parametros) throws SQLException {

        for (int i = 0; i < parametros.length; i++) {

            sentencia.setObject(i + 1, parametros[i]);
        }
    }

    // Una descripción vacía se guarda como NULL y no como texto en blanco.

    protected String textoONull(String texto) {

        return texto == null || texto.isBlank() ? null : texto;
    }

    // Ejecuta un procedimiento de consulta de inventario y convierte cada fila con leerInventario().

    private ArrayList<Object[]> consultarInventarios(String llamada, Object... parametros) throws SQLException {

        ArrayList<Object[]> resultados = new ArrayList<>();

        try (Connection conexion = conectar();
                CallableStatement sentencia = conexion.prepareCall(llamada)) {

            asignarParametros(sentencia, parametros);

            try (ResultSet datos = sentencia.executeQuery()) {

                // next() avanza a la siguiente fila; devuelve false cuando ya no quedan.

                while (datos.next()) {

                    resultados.add(leerInventario(datos));
                }
            }
        }

        return resultados;
    }

    // Convierte una fila de los procedimientos INVENTORY_CONSULTAR* en un arreglo de 14 posiciones.
    // Los nombres deben coincidir con las columnas y alias del SELECT del procedimiento.
    // El orden lo lee InventarioController.respuestaInventarios(); si se cambia aquí, hay que cambiarlo allá.

    private Object[] leerInventario(ResultSet datos) throws SQLException {

        return new Object[] {
                datos.getLong("Inventory_ID"),            // 0
                datos.getInt("User_ID"),                  // 1  creador
                datos.getString("Created_By_User_Name"),  // 2
                datos.getObject("Updated_By_User_ID"),    // 3  getObject: puede ser NULL (getInt daría 0)
                datos.getString("Updated_By_User_Name"),  // 4
                datos.getInt("Classroom_ID"),             // 5
                datos.getLong("Product_ID"),              // 6
                datos.getString("Product_Name"),          // 7
                datos.getString("Product_Type"),          // 8
                datos.getInt("Quantity"),                 // 9
                datos.getString("Product_Description"),   // 10
                datos.getString("Product_State"),         // 11
                datos.getString("Created_At"),            // 12
                datos.getString("Updated_At")             // 13
        };
    }
}
