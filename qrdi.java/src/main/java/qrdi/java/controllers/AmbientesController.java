package qrdi.java.controllers;

import java.sql.SQLException;
import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import org.springframework.beans.factory.annotation.Value;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.stereotype.Controller;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.RequestParam;

import jakarta.servlet.http.HttpSession;
import qrdi.java.errores.RegistroErrores;
import qrdi.java.models.AmbientesModel;

// Controlador REST para gestión de ambientes.

@Controller
public class AmbientesController {

    // Configuración de la conexión a la base de datos y la sesión de Laravel

    @Value("${spring.datasource.url}")
    private String url;

    @Value("${spring.datasource.username}")
    private String usuarioBd;

    @Value("${spring.datasource.password:}")
    private String claveBd;

    // Crea instancia nueva del modelo configurada con datos de conexión.

    private AmbientesModel nuevoModelo() {

        AmbientesModel modelo = new AmbientesModel();
        modelo.configurarConexion(url, usuarioBd, claveBd);

        return modelo;

    }

    // GET/ambiente/consultar-qr - Consulta ambiente por código QR.

    // Valida que instructor no tenga otro ambiente asignado y retorna datos +
    // inventario.

    @GetMapping("/ambiente/consultar-qr")

    public ResponseEntity<Map<String, Object>> consultarQR(

            @RequestParam(value = "qr", required = false) String codigoQr,
            HttpSession session) {

        // Validación de sesión del instructor.

        ResponseEntity<Map<String, Object>> validacion = validarSesion(session);

        // Si la validación de sesión falla, se retorna la respuesta correspondiente.

        if (validacion != null) {

            return validacion;
        }

        // Si el código QR no es proporcionado, se retorna un error.

        if (codigoQr == null || codigoQr.isBlank()) {

            return error("El código QR no puede estar vacío.", HttpStatus.UNPROCESSABLE_ENTITY);
        }

        // Obtener ID del instructor desde la sesión.

        int userId = (int) session.getAttribute("user_id");
        AmbientesModel modelo = nuevoModelo();

        // Verificar si instructor ya tiene ambiente asignado.

        try {

            if (modelo.tieneAmbienteAsignado(userId)) {

                return error(
                    "Ya tiene un ambiente sin entregar. Termine la clase y espere el visto bueno de recepción.",
                        HttpStatus.CONFLICT
                    );
            }

        } catch (SQLException e) {

            return errorInterno("No se pudo verificar la asignación.", "AmbientesController: Error verificando asignación", e);
        }

        // Consultar el modelo y su metodo para confirmar la existencia del ambiente por
        // código QR.

        ArrayList<Object> resultados;

        try {

            resultados = modelo.consultarAmbientePorQR(codigoQr);

        } catch (SQLException e) {

            return errorInterno("No se pudo consultar el ambiente.", "AmbientesController.consultarQR", e);
        }

        // Si el modelo no devuelve un resultado el ambiente con el codigo del qr ingresado.

        if (resultados.isEmpty()) {

            return respuesta(false, "No se encontró un ambiente para el código QR leído.", null, HttpStatus.NOT_FOUND);

        }

        // Si no se devuelve una lista tipo array o no tiene los suficientes elementos de muestra error:

        if (!(resultados.get(0) instanceof Object[] fila) || fila.length < 8) {

            return errorInterno("No fue posible consultar el ambiente.", "AmbientesController.consultarQR (resultado)",
                    new IllegalStateException("Resultado inesperado de AMBIENTE_CONSULTAR_QR."));
        }

        int classroomId = (int) fila[0];

        // Obtener inventario del ambiente.

        ArrayList<Object> inventario;

        try {

            inventario = modelo.obtenerInventarioAmbiente(classroomId);

        } catch (SQLException e) {

            return errorInterno(

                "El inventario del ambiente no está disponible o no existe.",
                "AmbientesController.consultarQR (inventario)", e
            );
        }

        // Construir la respuesta con los detalles del ambiente y su inventario.

        Map<String, Object> ambiente = construirAmbiente(fila);

        Map<String, Object> respuestaConInventario = new LinkedHashMap<>();

        respuestaConInventario.put("ambiente", ambiente);
        try {

            respuestaConInventario.put("inventario", construirInventario(inventario));

        } catch (IllegalStateException e) {

            return errorInterno("No fue posible consultar el inventario del ambiente.",
                    "AmbientesController.consultarQR (armado del inventario)", e);
        }

        return respuesta(true, "Ambiente encontrado. Confirme la asignación.",

                respuestaConInventario, HttpStatus.OK);
    }

    // Construye mapa JSON estructurado con datos del ambiente.
    private Map<String, Object> construirAmbiente(Object[] fila) {

        Map<String, Object> ambiente = new LinkedHashMap<>();
        Map<String, Object> qr = new LinkedHashMap<>();

        ambiente.put("id", fila[0]);
        ambiente.put("numero_ambiente", fila[1]);
        ambiente.put("capacidad", fila[2]);
        ambiente.put("estado_ambiente", fila[3]);
        ambiente.put("observaciones", fila[4]);

        qr.put("id", fila[5]);
        qr.put("value", fila[6]);
        qr.put("name", fila[7]);
        ambiente.put("qr", qr);

        return ambiente;
    }

    // Construye lista JSON con items de inventario.
    private List<Map<String, Object>> construirInventario(ArrayList<Object> items) {

        List<Map<String, Object>> inventario = new ArrayList<>();

        for (Object item : items) {
            
            if (!(item instanceof Object[] fila) || fila.length < 4) {

                throw new IllegalStateException("El modelo devolvió un inventario inválido.");
            }

            Map<String, Object> itemMap = new LinkedHashMap<>();

            itemMap.put("id", fila[0]);
            itemMap.put("nombre", fila[1]);
            itemMap.put("cantidad", fila[2]);
            itemMap.put("estado", fila[3]);
            inventario.add(itemMap);
        }

        return inventario;
    }


    // Metodos de respuesta y validación de sesión.


    // Valida que usuario tenga sesión activa.

    private ResponseEntity<Map<String, Object>> validarSesion(HttpSession session) {

        if (session.getAttribute("user_id") == null) {

            return error("Inicie sesión para continuar.", HttpStatus.UNAUTHORIZED);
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
