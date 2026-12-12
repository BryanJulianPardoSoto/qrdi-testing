package qrdi.java.controllers;

import java.sql.SQLException;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import org.springframework.beans.factory.annotation.Value;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.stereotype.Controller;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestParam;

import jakarta.servlet.http.HttpSession;
import qrdi.java.errores.RegistroErrores;
import qrdi.java.models.AsignarAmbienteModel;

// Controlador REST para la asignación de ambientes.

// ---------------------------------------------------------------------
// Flujo completo:
//   1. GET  /ambiente/consultar-qr       -> la modal muestra el ambiente y su inventario (AmbientesController)
//   2. POST /ambiente/asignar             -> el instructor acepta     ('assigned')
//   3. GET  /ambiente/mi-asignacion       -> pestaña "Mi ambiente"
//   4. POST /ambiente/terminar            -> el instructor entrega    ('return_pending')
//   5. GET  /ambiente/asignaciones        -> recepción ve la lista
//   6. POST /ambiente/asignaciones/aceptar -> recepción da visto bueno ('completed')
//   7. GET  /ambiente/asignaciones/aceptadas -> recepción consulta el historial de aceptadas
// ---------------------------------------------------------------------

@Controller
public class AsignacionAmbienteController {

    @Value("${spring.datasource.url}")
    private String url;

    @Value("${spring.datasource.username}")
    private String usuarioBd;

    @Value("${spring.datasource.password:}")
    private String claveBd;

    // Crea instancia nueva del modelo de asignaciones configurada con datos de conexión.

    private AsignarAmbienteModel nuevoModeloAsignacion() {

        AsignarAmbienteModel modelo = new AsignarAmbienteModel();
        modelo.configurarConexion(url, usuarioBd, claveBd);
        return modelo;

    }

    // ---------------------------------------------------------------------
    // Asignación del ambiente (instructor)
    // ---------------------------------------------------------------------

    // POST /ambiente/asignar - Registra la asignación del ambiente escaneado.
    // Recibe el código QR (no el ID del ambiente) para que solo se pueda asignar
    // un ambiente cuyo código se haya leído con la cámara.

    @PostMapping("/ambiente/asignar")

    public ResponseEntity<Map<String, Object>> asignarAmbiente(

            @RequestParam(value = "qr", required = false) String codigoQr,

            HttpSession session) {

        ResponseEntity<Map<String, Object>> validacion = validarSesion(session);

        if (validacion != null) {

            return validacion;
        }

        if (codigoQr == null || codigoQr.isBlank()) {

            return error("El código QR no puede estar vacío.", HttpStatus.UNPROCESSABLE_ENTITY);
        }

        // Obtener el ID del usuario desde la sesión.

        int userId = ((Number) session.getAttribute("user_id")).intValue();

        try {

            // ASIGNACION_REGISTRAR valida todo dentro de una transacción y devuelve un texto.

            String resultado = nuevoModeloAsignacion().registrarAsignacion(userId, codigoQr);

            if ("ya_asignado".equals(resultado)) {

                return error("Ya tiene un ambiente sin entregar. Termine la clase y espere el visto bueno de recepción.",
                
                        HttpStatus.CONFLICT);
            }
            if ("ambiente_ocupado".equals(resultado)) {

                return error("Este ambiente está asignado a otro instructor.", HttpStatus.CONFLICT);
            }
            if ("ambiente_no_disponible".equals(resultado)) {

                return error("El ambiente no existe o no está disponible.", HttpStatus.NOT_FOUND);
            }
            if ("usuario_no_encontrado".equals(resultado)) {

                return error("Inicie sesión para continuar.", HttpStatus.UNAUTHORIZED);
            }
            if (!"asignado".equals(resultado)) {

                return error("No se pudo registrar la asignación. Intente nuevamente.",
                        HttpStatus.INTERNAL_SERVER_ERROR);
            }
            return respuesta(true, "Ambiente asignado exitosamente.", null, HttpStatus.OK);

        } catch (SQLException e) {

            return errorInterno("No se pudo registrar la asignación. Intente nuevamente.", "AsignacionAmbienteController: Error asignando ambiente", e);
        }
    }

    // GET /ambiente/mi-asignacion - Devuelve el ambiente que el instructor tiene sin entregar.
    // data = null cuando no tiene ninguno; la vista usa esto para decidir qué pestaña mostrar.

    @GetMapping("/ambiente/mi-asignacion")

    public ResponseEntity<Map<String, Object>> consultarMiAsignacion(HttpSession session) {

        ResponseEntity<Map<String, Object>> validacion = validarSesion(session);

        if (validacion != null) {
            return validacion;
        }

        int userId = ((Number) session.getAttribute("user_id")).intValue();

        try {

            Map<String, Object> asignacion = nuevoModeloAsignacion().consultarAsignacionActiva(userId);

            if (asignacion == null) {
                return respuesta(true, "No tiene un ambiente asignado.", null, HttpStatus.OK);
            }

            return respuesta(true, "Asignación consultada.", asignacion, HttpStatus.OK);

        } catch (SQLException e) {

            return errorInterno("No se pudo consultar su asignación.", "AsignacionAmbienteController: Error consultando asignación", e);
        }
    }

    // POST /ambiente/terminar - El instructor termina la clase y entrega el ambiente.
    // La observación es opcional (máximo 500 caracteres) y la lee recepción.

    @PostMapping("/ambiente/terminar")

    public ResponseEntity<Map<String, Object>> terminarAsignacion(

            @RequestParam(value = "observacion", required = false) String observacion,
            HttpSession session) {

        ResponseEntity<Map<String, Object>> validacion = validarSesion(session);

        if (validacion != null) {
            return validacion;
        }

        if (observacion != null && observacion.length() > 500) {

            return error("La observación no puede superar los 500 caracteres.", HttpStatus.UNPROCESSABLE_ENTITY);
        }

        int userId = ((Number) session.getAttribute("user_id")).intValue();

        try {

            if (!nuevoModeloAsignacion().terminarAsignacion(userId, observacion)) {

                return error("No tiene un ambiente en clase para entregar.", HttpStatus.CONFLICT);
            }

            return respuesta(true, "Entrega enviada. Recepción debe dar el visto bueno.", null, HttpStatus.OK);

        } catch (SQLException e) {

            return errorInterno("No se pudo registrar la entrega. Intente nuevamente.", "AsignacionAmbienteController: Error terminando asignación", e);
        }
    }

    // ---------------------------------------------------------------------
    // Ambientes asignados (recepción y administrador)
    // ---------------------------------------------------------------------

    // GET /ambiente/asignaciones - Lista los ambientes en clase y las entregas pendientes.

    @GetMapping("/ambiente/asignaciones")

    public ResponseEntity<Map<String, Object>> consultarAsignaciones(HttpSession session) {

        ResponseEntity<Map<String, Object>> validacion = validarRecepcion(session);

        if (validacion != null) {
            return validacion;
        }

        try {

            List<Map<String, Object>> asignaciones = nuevoModeloAsignacion().consultarAsignaciones();

            return respuesta(true, "Asignaciones consultadas.", asignaciones, HttpStatus.OK);

        } catch (SQLException e) {

            return errorInterno("No se pudieron consultar los ambientes asignados.", "AsignacionAmbienteController: Error consultando asignaciones", e);
        }
    }

    // GET /ambiente/asignaciones/aceptadas - Lista el historial de entregas aceptadas.
    // Filtros opcionales: número del ambiente (exacto) e instructor (parte del nombre, máximo 255 caracteres).

    @GetMapping("/ambiente/asignaciones/aceptadas")

    public ResponseEntity<Map<String, Object>> consultarAsignacionesAceptadas(

            @RequestParam(value = "ambiente", required = false) String ambienteStr,
            @RequestParam(value = "instructor", required = false) String instructor,
            HttpSession session) {

        ResponseEntity<Map<String, Object>> validacion = validarRecepcion(session);

        if (validacion != null) {
            return validacion;
        }

        Integer numeroAmbiente = null;

        if (ambienteStr != null && !ambienteStr.isBlank()) {

            try {

                numeroAmbiente = Integer.parseInt(ambienteStr.trim());

            } catch (NumberFormatException e) {

                return error("El número del ambiente debe ser un número válido.", HttpStatus.UNPROCESSABLE_ENTITY);
            }
        }

        if (instructor != null && instructor.length() > 255) {

            return error("El nombre del instructor no puede superar los 255 caracteres.", HttpStatus.UNPROCESSABLE_ENTITY);
        }

        try {

            List<Map<String, Object>> asignaciones = nuevoModeloAsignacion().consultarAsignacionesAceptadas(numeroAmbiente, instructor);

            return respuesta(true, "Asignaciones aceptadas consultadas.", asignaciones, HttpStatus.OK);

        } catch (SQLException e) {

            return errorInterno("No se pudo consultar el historial de asignaciones aceptadas.", "AsignacionAmbienteController: Error consultando asignaciones aceptadas", e);
        }
    }

    // POST /ambiente/asignaciones/aceptar - Recepción da el visto bueno a una entrega.
    // Guarda el usuario de la sesión como quien recibió el ambiente.

    @PostMapping("/ambiente/asignaciones/aceptar")

    public ResponseEntity<Map<String, Object>> aceptarEntrega(

            @RequestParam(value = "assignmentId", required = false) String assignmentIdStr,
            HttpSession session) {

        ResponseEntity<Map<String, Object>> validacion = validarRecepcion(session);

        if (validacion != null) {
            return validacion;
        }

        int assignmentId;

        try {

            assignmentId = Integer.parseInt(assignmentIdStr);

        } catch (NumberFormatException e) {

            return error("El ID de la asignación debe ser un número válido.", HttpStatus.UNPROCESSABLE_ENTITY);
        }

        int recepcionUserId = ((Number) session.getAttribute("user_id")).intValue();

        try {

            if (!nuevoModeloAsignacion().aceptarEntrega(assignmentId, recepcionUserId)) {

                return error("La entrega no existe o el instructor aún no ha terminado la clase.",
                        HttpStatus.CONFLICT);
            }

            return respuesta(true, "Entrega aceptada. El ambiente quedó disponible.", null, HttpStatus.OK);

        } catch (SQLException e) {

            return errorInterno("No se pudo aceptar la entrega. Intente nuevamente.", "AsignacionAmbienteController: Error aceptando entrega", e);
        }
    }

    // Metodos de respuesta y validación de sesión.

    // Valida que usuario tenga sesión activa.

    private ResponseEntity<Map<String, Object>> validarSesion(HttpSession session) {

        if (session.getAttribute("user_id") == null) {

            return error("Inicie sesión para continuar.", HttpStatus.UNAUTHORIZED);
        }

        return null;
    }

    // Valida que el usuario tenga sesión y sea Administrador (1) o Recepción (4).
    // Mismos roles que el permiso 'ambientes.asignados' de Laravel (config/permisos.php).

    private ResponseEntity<Map<String, Object>> validarRecepcion(HttpSession session) {

        if (session.getAttribute("user_id") == null) {

            return error("Inicie sesión para continuar.", HttpStatus.UNAUTHORIZED);
        }

        Object rol = session.getAttribute("user_role");

        if (!(rol instanceof Number numero) || (numero.intValue() != 1 && numero.intValue() != 4)) {

            return error("No tiene permiso para gestionar los ambientes asignados.", HttpStatus.FORBIDDEN);
        }

        return null;
    }

    // Construye respuesta JSON de éxito.
    private ResponseEntity<Map<String, Object>> respuesta(

            boolean success, String mensaje, Object datos, HttpStatus estado) {

        Map<String, Object> body = new LinkedHashMap<>();

        body.put("success", success);
        body.put("message", mensaje);
        body.put("data", datos);

        return ResponseEntity.status(estado).body(body);
    }

    // Construye respuesta JSON de error.
    private ResponseEntity<Map<String, Object>> error(String mensaje, HttpStatus estado) {

        return ResponseEntity.status(estado).body(Map.of(

                "success", false,
                "message", mensaje));
    }

    // Registra el detalle técnico para /logerrores y responde solo un mensaje genérico con el código.
    private ResponseEntity<Map<String, Object>> errorInterno(String mensaje, String origen, Exception e) {

        String id = RegistroErrores.registrar(origen, e);
        return ResponseEntity.status(HttpStatus.INTERNAL_SERVER_ERROR).body(Map.of(
                "success", false,
                "message", RegistroErrores.mensajeUsuario(mensaje, id),
                "errorId", id));
    }
}
