package qrdi.java.controllers;

import java.sql.SQLException;
import java.util.Map;

import org.springframework.beans.factory.annotation.Value;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;

import jakarta.servlet.http.HttpSession;
import qrdi.java.errores.RegistroErrores;
import qrdi.java.models.InventarioModel;

// Clase base del módulo de inventario. Reúne lo que comparten InventarioController
// y ProductosController: conexión al modelo, validación de sesión y respuestas JSON.
//
// Es abstract y no tiene @Controller ni rutas: solo se usa para heredar (extends).
// Si ProductosController heredara directamente de InventarioController, heredaría también
// sus rutas y Spring las registraría dos veces (error "Ambiguous mapping" al arrancar).
//
// Los métodos son protected: los ven las clases hijas, pero no otras clases del proyecto.

public abstract class InventarioBaseController {

    // Spring inyecta los datos de conexión de application.properties también en las
    // clases hijas; aquí se guardan y se entregan al modelo.

    @Value("${spring.datasource.url}")
    private String url;

    @Value("${spring.datasource.username}")
    private String usuarioBd;

    @Value("${spring.datasource.password:}")
    private String claveBd;

    // Entrega los datos de conexión al modelo que crea cada controlador hijo
    // (InventarioModel o ProductosModel). <T extends InventarioModel> significa
    // "InventarioModel o cualquier clase que herede de él", y se devuelve con su mismo tipo:
    // configurar(new ProductosModel()) devuelve un ProductosModel.

    protected <T extends InventarioModel> T configurar(T modelo) {

        modelo.configurarConexion(url, usuarioBd, claveBd);
        return modelo;
    }

    // ===================================================================
    // Sesión
    // ===================================================================

    // Protege la vista y todas las APIs. Retorna null si hay sesión con rol de administrador (1);
    // si no, retorna la respuesta de error: 401 sin sesión, 403 con otro rol.

    protected ResponseEntity<Map<String, Object>> validarAdministrador(HttpSession session) {

        if (session.getAttribute("user_id") == null) {

            return error("Inicie sesión para continuar.", HttpStatus.UNAUTHORIZED);
        }

        Object rol = session.getAttribute("user_role");

        if (!(rol instanceof Number numero) || numero.intValue() != 1) {

            return error("No tiene permiso para gestionar el inventario.", HttpStatus.FORBIDDEN);
        }

        return null;
    }

    // ID del usuario de la sesión. Se llama después de validarAdministrador(), que garantiza que existe.

    protected int usuarioSesion(HttpSession session) {

        return ((Number) session.getAttribute("user_id")).intValue();
    }

    // ===================================================================
    // Respuestas JSON
    // ===================================================================

    // 200 con datos: { success: true, message, <clave>: datos }.

    protected ResponseEntity<Map<String, Object>> respuesta(String mensaje, String clave, Object datos) {

        return ResponseEntity.ok(Map.of(
                "success", true,
                "message", mensaje,
                clave, datos));
    }

    // 200 sin datos, para registrar, actualizar o eliminar: { success: true, message }.

    protected ResponseEntity<Map<String, Object>> exito(String mensaje) {

        return ResponseEntity.ok(Map.of("success", true, "message", mensaje));
    }

    // Error controlado (401, 403, 422): { success: false, message }.

    protected ResponseEntity<Map<String, Object>> error(String mensaje, HttpStatus estado) {

        return ResponseEntity.status(estado).body(Map.of(
                "success", false,
                "message", mensaje));
    }

    // Atajo para los errores de validación de datos (422).

    protected ResponseEntity<Map<String, Object>> invalido(String mensaje) {

        return error(mensaje, HttpStatus.UNPROCESSABLE_ENTITY);
    }

    // Errores al escribir. SQLSTATE 45000 es un error de negocio lanzado con SIGNAL en el
    // procedimiento (p. ej. nombre de producto repetido): su texto es para el usuario y se
    // responde con 422. Cualquier otro error SQL es técnico y pasa a errorInterno().

    protected ResponseEntity<Map<String, Object>> errorEscritura(String mensaje, String origen, SQLException e) {

        if ("45000".equals(e.getSQLState())) {

            return invalido(e.getMessage());
        }

        return errorInterno(mensaje, origen, e);
    }

    // Error técnico (500). Guarda el detalle en el registro de errores (/logerrores) y al
    // navegador solo le envía un mensaje genérico con el código para reportarlo.

    protected ResponseEntity<Map<String, Object>> errorInterno(String mensaje, String origen, Exception e) {

        String id = RegistroErrores.registrar(origen, e);

        return ResponseEntity.status(HttpStatus.INTERNAL_SERVER_ERROR).body(Map.of(
                "success", false,
                "message", RegistroErrores.mensajeUsuario(mensaje, id),
                "errorId", id));
    }
}
