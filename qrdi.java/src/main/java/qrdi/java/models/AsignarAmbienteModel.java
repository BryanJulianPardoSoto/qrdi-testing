package qrdi.java.models;

import java.sql.CallableStatement;
import java.sql.Connection;
import java.sql.DriverManager;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.sql.Types;
import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;

// Gestiona el ciclo de vida de la asignación de un ambiente a un instructor.
// Todas las operaciones usan los procedimientos de sql/02_procedimientos/asignacion_ambientes/.
//
// Flujo:
//   1. registrarAsignacion   -> el instructor escanea el QR y acepta      (estado 'assigned')
//   2. terminarAsignacion    -> el instructor termina la clase             (estado 'return_pending')
//   3. aceptarEntrega        -> recepción da el visto bueno                (estado 'completed')
//   consultarAsignacionActiva -> pestaña "Mi ambiente" del instructor
//   consultarAsignaciones     -> vista "Ambientes asignados" de recepción
//   consultarAsignacionesAceptadas -> historial de entregas aceptadas en la misma vista

public class AsignarAmbienteModel {

    private String url;
    private String usuarioBd;
    private String claveBd;

    // Recibe desde el controlador los datos necesarios para abrir conexiones a la base de datos.

    public void configurarConexion(String url, String usuarioBd, String claveBd) {
        this.url = url;
        this.usuarioBd = usuarioBd;
        this.claveBd = claveBd;
    }

    // Abre una conexión nueva con los parámetros configurados.

    private Connection conectar() throws SQLException {
        return DriverManager.getConnection(url, usuarioBd, claveBd);
    }

    // Paso 1: registra la asignación a partir del código QR escaneado.
    // Devuelve el texto de la columna 'resultado' de ASIGNACION_REGISTRAR:
    // 'asignado', 'usuario_no_encontrado', 'ambiente_no_disponible', 'ya_asignado' o 'ambiente_ocupado'.

    public String registrarAsignacion(int userId, String codigoQr) throws SQLException {

        try (Connection conexion = conectar();
        
                CallableStatement sentencia = conexion.prepareCall("{CALL ASIGNACION_REGISTRAR(?,?)}")) {

            sentencia.setInt(1, userId);
            sentencia.setString(2, codigoQr);

            // El procedimiento siempre devuelve una fila con la columna 'resultado'.
            try (
                
                ResultSet datos = sentencia.executeQuery()) {

                return datos.next() ? datos.getString("resultado") : "error";
            }
        }
    }

    // Consulta el ambiente que el instructor tiene sin entregar.
    // Devuelve null si no tiene ninguno; si lo tiene, un mapa listo para enviar como JSON.

    public Map<String, Object> consultarAsignacionActiva(int userId) throws SQLException {

        try (Connection conexion = conectar();

                CallableStatement sentencia = conexion.prepareCall("{CALL ASIGNACION_CONSULTAR_ACTIVA(?)}")) {

            sentencia.setInt(1, userId);

            try (ResultSet datos = sentencia.executeQuery()) {

                // Sin filas significa que el instructor no tiene ambiente asignado.
                if (!datos.next()) {

                    return null;
                }

                // Formación de estructura clave,valor para retornar a controlador.

                Map<String, Object> asignacion = new LinkedHashMap<>();

                asignacion.put("id", datos.getInt("Assignment_ID"));
                asignacion.put("estado", datos.getString("Assignment_Status"));
                asignacion.put("asignado_desde", datos.getString("Assigned_At"));
                asignacion.put("entregado_en", datos.getString("Return_Requested_At"));
                asignacion.put("observacion_entrega", datos.getString("Return_Observation"));
                asignacion.put("ambiente_id", datos.getInt("Classroom_ID"));
                asignacion.put("numero_ambiente", datos.getInt("Classroom_Number"));
                asignacion.put("capacidad", datos.getInt("Capacity_Number"));
                asignacion.put("observaciones", datos.getString("Classroom_Obs"));

                return asignacion;
            }
        }
    }

    // Paso 2: el instructor termina la clase y deja una observación corta para recepción.
    // Devuelve true si se registró la entrega; false si no tenía un ambiente en clase.

    public boolean terminarAsignacion(int userId, String observacion) throws SQLException {

        // Una observación vacía se guarda como NULL.
        String observacionFinal = observacion == null || observacion.isBlank() ? null : observacion.trim();

        try (Connection conexion = conectar();
                CallableStatement sentencia = conexion.prepareCall("{CALL ASIGNACION_TERMINAR(?,?)}")) {

            sentencia.setInt(1, userId);
            sentencia.setString(2, observacionFinal);

            // 'resultado' = 1 cuando el UPDATE cambió la asignación.
            try (ResultSet datos = sentencia.executeQuery()) {

                return datos.next() && datos.getInt("resultado") > 0;
            }
        }
    }

    // Lista para recepción los ambientes sin entregar (en clase y esperando visto bueno).
    // Cada elemento es un mapa listo para enviar como JSON.

    public List<Map<String, Object>> consultarAsignaciones() throws SQLException {

        List<Map<String, Object>> asignaciones = new ArrayList<>();

        try (Connection conexion = conectar();
                CallableStatement sentencia = conexion.prepareCall("{CALL ASIGNACION_LISTAR()}");
                ResultSet datos = sentencia.executeQuery()) {

            while (datos.next()) {

                Map<String, Object> asignacion = new LinkedHashMap<>();
                asignacion.put("id", datos.getInt("Assignment_ID"));
                asignacion.put("estado", datos.getString("Assignment_Status"));
                asignacion.put("asignado_desde", datos.getString("Assigned_At"));
                asignacion.put("entregado_en", datos.getString("Return_Requested_At"));
                asignacion.put("observacion_entrega", datos.getString("Return_Observation"));
                asignacion.put("numero_ambiente", datos.getInt("Classroom_Number"));
                asignacion.put("instructor", datos.getString("User_Name"));
                asignaciones.add(asignacion);
            }
        }

        return asignaciones;
    }

    // Lista para recepción el historial de asignaciones aceptadas ('completed').
    // Filtros opcionales (null = sin filtro): número exacto del ambiente y parte del nombre del instructor.

    public List<Map<String, Object>> consultarAsignacionesAceptadas(Integer numeroAmbiente, String instructor) throws SQLException {

        List<Map<String, Object>> asignaciones = new ArrayList<>();

        try (Connection conexion = conectar();
                CallableStatement sentencia = conexion.prepareCall("{CALL ASIGNACION_LISTAR_ACEPTADAS(?,?)}")) {

            // Un filtro vacío se envía como NULL para que el procedimiento lo ignore.
            if (numeroAmbiente == null) {
                sentencia.setNull(1, Types.INTEGER);
            } else {
                sentencia.setInt(1, numeroAmbiente);
            }

            if (instructor == null || instructor.isBlank()) {
                sentencia.setNull(2, Types.VARCHAR);
            } else {
                sentencia.setString(2, instructor.trim());
            }

            try (ResultSet datos = sentencia.executeQuery()) {

                while (datos.next()) {

                    Map<String, Object> asignacion = new LinkedHashMap<>();
                    asignacion.put("id", datos.getInt("Assignment_ID"));
                    asignacion.put("numero_ambiente", datos.getInt("Classroom_Number"));
                    asignacion.put("instructor", datos.getString("Instructor_Name"));
                    asignacion.put("asignado_desde", datos.getString("Assigned_At"));
                    asignacion.put("entregado_en", datos.getString("Return_Requested_At"));
                    asignacion.put("aceptado_en", datos.getString("Completed_At"));
                    asignacion.put("observacion_entrega", datos.getString("Return_Observation"));
                    asignacion.put("recibido_por", datos.getString("Received_By_Name"));
                    asignaciones.add(asignacion);
                }
            }
        }

        return asignaciones;
    }

    // Paso 3: recepción da el visto bueno y el ambiente queda libre.
    // Devuelve true si se cerró la asignación; false si no existe o el instructor aún no la entregó.

    public boolean aceptarEntrega(int assignmentId, int recepcionUserId) throws SQLException {

        try (Connection conexion = conectar();
                CallableStatement sentencia = conexion.prepareCall("{CALL ASIGNACION_ACEPTAR_ENTREGA(?,?)}")) {

            sentencia.setInt(1, assignmentId);
            sentencia.setInt(2, recepcionUserId);

            try (ResultSet datos = sentencia.executeQuery()) {

                return datos.next() && datos.getInt("resultado") > 0;
            }
        }
    }
}
