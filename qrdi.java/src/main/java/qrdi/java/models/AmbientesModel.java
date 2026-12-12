package qrdi.java.models;

import java.sql.PreparedStatement;
import java.sql.Connection;
import java.sql.DriverManager;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;

// Gestiona las operaciones de base de datos para ambientes.
// Usa los procedimientos de sql/02_procedimientos/ambientes/.
// Responsable de consultar ambientes por QR, traer su inventario y validar si el instructor ya tiene uno.
// El ciclo de vida de la asignación (registrar, terminar, aceptar) está en AsignarAmbienteModel.
public class AmbientesModel {

    private String url;
    private String usuarioBd;
    private String claveBd;

    // Configura los parámetros de conexión a la base de datos MySQL.
    public void configurarConexion(String url, String usuarioBd, String claveBd) {
        this.url = url;
        this.usuarioBd = usuarioBd;
        this.claveBd = claveBd;
    }

    // Abre una nueva conexión a la base de datos.

    private Connection conectar() throws SQLException {
        return DriverManager.getConnection(url, usuarioBd, claveBd);
    }

    
    public ArrayList<Object> consultarAmbientePorQR(String codigoQr) throws SQLException {

        ArrayList<Object> resultados = new ArrayList<>();

        try (Connection conexion = conectar();
             PreparedStatement sentencia = conexion.prepareStatement("CALL AMBIENTE_CONSULTAR_QR(?)")) {

            sentencia.setString(1, codigoQr);

            try (ResultSet datos = sentencia.executeQuery()) {

                if (datos.next()) {
                    
                    resultados.add(leerAmbiente(datos));
                }
            }

        }

        return resultados;
    }

    // Comprueba si el instructor tiene un ambiente sin entregar.
    // Cuenta 'assigned' (en clase) y 'return_pending' (esperando visto bueno de recepción):
    // mientras recepción no acepte la entrega, el instructor no puede escanear otro ambiente.
    public boolean tieneAmbienteAsignado(int userId) throws SQLException {
        try (Connection conexion = conectar();
             PreparedStatement sentencia = conexion.prepareStatement("CALL AMBIENTE_TIENE_ASIGNACION(?)")) {
            sentencia.setInt(1, userId);

            try (
                
            ResultSet datos = sentencia.executeQuery()
            
            ) {

                if (!datos.next()) {

                    throw new SQLException("No se pudo verificar la asignación.");
                }
                return datos.getInt("total") > 0;
            }
        }
    }


    public ArrayList<Object> obtenerInventarioAmbiente(int classroomId) throws SQLException {

        ArrayList<Object> resultados = new ArrayList<>();

        try (Connection conexion = conectar();
             PreparedStatement sentencia = conexion.prepareStatement("CALL AMBIENTE_CONSULTAR_INVENTARIO(?)")) {

            sentencia.setInt(1, classroomId);

            try (ResultSet datos = sentencia.executeQuery()) {

                while (datos.next()) {

                    Object[] item = new Object[] {

                            datos.getInt("Inventory_ID"),
                            datos.getString("Product_Name"),
                            datos.getInt("Quantity"),
                            datos.getString("Product_State")
                    };
                    resultados.add(item);
                }
            }

        }

        return resultados;
    }

    // El registro de la asignación ahora lo hace AsignarAmbienteModel.registrarAsignacion
    // con el procedimiento ASIGNACION_REGISTRAR.

    private Object[] leerAmbiente(ResultSet datos) throws SQLException {

        return new Object[] {
            
                datos.getInt("Classroom_ID"),
                datos.getInt("Classroom_Number"),
                datos.getInt("Capacity_Number"),
                datos.getInt("State"),
                datos.getString("Classroom_Obs"),
                datos.getInt("qr_id"),
                datos.getString("qr"),
                datos.getString("qr_name")
        };
    }
}

