package qrdi.java.controllers;

import java.net.URI;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;

import org.springframework.beans.factory.annotation.Value;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestParam;

import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpSession;
import qrdi.java.models.InventarioModel;

// Controlador del módulo de inventario (solo administrador, rol 1).
// Sirve la vista /inventario y la API /inventario/api/... de consultas, edición y eliminación.
// El catálogo de productos está en ProductosController; lo común (conexión, sesión,
// respuestas JSON y errores) se hereda de InventarioBaseController.
//
// Flujo de cada endpoint: validar sesión y rol -> validar datos -> llamar al modelo
// -> responder JSON. Si el modelo lanza SQLException, se convierte en 422 (error de negocio)
// o 500 (error técnico registrado en /logerrores).
//
// El registro de inventario lo hace Laravel (POST /inventario/registrar), no este controlador.

@Controller
public class InventarioController extends InventarioBaseController {

    // Límites de los campos editables (iguales a las columnas de INVENTORIES).

    private static final int CANTIDAD_MAXIMA = 50;
    private static final int DESCRIPCION_MAXIMA = 1000;

    @Value("${qrdi.laravel.url:http://localhost:8000}")
    private String laravelUrl = "http://localhost:8000";

    // Crea el modelo de inventario configurado para esta solicitud HTTP.

    private InventarioModel nuevoModelo() {

        return configurar(new InventarioModel());
    }

    // ===================================================================
    // Vista
    // ===================================================================

    // GET /inventario - Muestra la plantilla inventario.html.
    // phpBaseUrl arma los enlaces del panel lateral hacia las vistas de Laravel.
    // Los datos se cargan después con fetch desde inventario.js.

    @GetMapping("/inventario")
    public String mostrarInventario(HttpSession session, HttpServletRequest request, Model model) {

        if (validarAdministrador(session) != null) {

            return "redirect:/";
        }

        URI laravelBase = URI.create(laravelUrl);
        String port = laravelBase.getPort() < 0 ? "" : ":" + laravelBase.getPort();
        String path = laravelBase.getPath() == null ? "" : laravelBase.getPath();

        if (path.endsWith("/")) {

            path = path.substring(0, path.length() - 1);
        }

        model.addAttribute("phpBaseUrl",
                laravelBase.getScheme() + "://" + request.getServerName() + port + path);
        return "inventario";
    }

    // ===================================================================
    // API de consultas
    // ===================================================================

    // GET /inventario/api/ambientes - Lista de ambientes (ID y número).
    // inventario.js la usa para sugerir números en "N° de ambiente" y para traducir
    // el número escrito al ambienteId que se envía a /consultar-ambiente.

    @GetMapping("/inventario/api/ambientes")
    public ResponseEntity<Map<String, Object>> consultarAmbientes(HttpSession session) {

        ResponseEntity<Map<String, Object>> acceso = validarAdministrador(session);

        if (acceso != null) {

            return acceso;
        }

        try {

            ArrayList<Map<String, Object>> ambientes = new ArrayList<>();

            for (Object[] ambiente : nuevoModelo().consultarAmbientes()) {

                Map<String, Object> ambienteJson = new LinkedHashMap<>();
                ambienteJson.put("ambienteId", ambiente[0]);
                ambienteJson.put("numeroAmbiente", ambiente[1]);
                ambientes.add(ambienteJson);
            }

            return respuesta("Ambientes cargados correctamente", "ambientes", ambientes);

        } catch (SQLException e) {

            return errorInterno("No fue posible cargar los ambientes.",
                    "InventarioController.consultarAmbientes", e);
        }
    }

    // GET /inventario/api/consultar - Todos los inventarios activos (botón "Consultar todos").

    @GetMapping("/inventario/api/consultar")
    public ResponseEntity<Map<String, Object>> consultarInventarios(HttpSession session) {

        ResponseEntity<Map<String, Object>> acceso = validarAdministrador(session);

        if (acceso != null) {

            return acceso;
        }

        try {

            return respuestaInventarios(nuevoModelo().consultarInventario());

        } catch (SQLException e) {

            return errorInterno("No fue posible cargar los registros.",
                    "InventarioController.consultarInventarios", e);
        }
    }

    // GET /inventario/api/consultar-especifico?inventoryId= - Un inventario por su ID ("Consultar ID").
    // Long (y no long) permite recibir null cuando el parámetro no llega.

    @GetMapping("/inventario/api/consultar-especifico")
    public ResponseEntity<Map<String, Object>> consultarInventarioEspecifico(
            @RequestParam(value = "inventoryId", required = false) Long inventoryId,
            HttpSession session) {

        ResponseEntity<Map<String, Object>> acceso = validarAdministrador(session);

        if (acceso != null) {

            return acceso;
        }

        if (inventoryId == null || inventoryId < 1) {

            return invalido("Ingresa un número de registro válido.");
        }

        try {

            ArrayList<Object[]> inventarios = nuevoModelo().consultarInventarioEspecifico(inventoryId);

            if (inventarios.isEmpty()) {

                return error("No se encontró un registro activo con ese número.", HttpStatus.NOT_FOUND);
            }

            return respuestaInventarios(inventarios);

        } catch (SQLException e) {

            return errorInterno("No fue posible buscar el registro.",
                    "InventarioController.consultarInventarioEspecifico", e);
        }
    }

    // GET /inventario/api/consultar-ambiente?ambienteId= - Inventario de un ambiente.

    @GetMapping("/inventario/api/consultar-ambiente")
    public ResponseEntity<Map<String, Object>> consultarInventarioPorAmbiente(
            @RequestParam(value = "ambienteId", required = false) Integer ambienteId,
            HttpSession session) {

        ResponseEntity<Map<String, Object>> acceso = validarAdministrador(session);

        if (acceso != null) {

            return acceso;
        }

        if (ambienteId == null || ambienteId < 1) {

            return invalido("Elige un ambiente válido.");
        }

        try {

            return respuestaInventarios(nuevoModelo().consultarInventarioPorAmbiente(ambienteId));

        } catch (SQLException e) {

            return errorInterno("No fue posible buscar los registros del ambiente.",
                    "InventarioController.consultarInventarioPorAmbiente", e);
        }
    }

    // GET /inventario/api/consultar-producto?productId= - Ambientes donde está un producto.

    @GetMapping("/inventario/api/consultar-producto")
    public ResponseEntity<Map<String, Object>> consultarInventarioPorProducto(
            @RequestParam(value = "productId", required = false) Long productId,
            HttpSession session) {

        ResponseEntity<Map<String, Object>> acceso = validarAdministrador(session);

        if (acceso != null) {

            return acceso;
        }

        if (productId == null || productId < 1) {

            return invalido("Elige un producto válido.");
        }

        try {

            return respuestaInventarios(nuevoModelo().consultarInventarioPorProducto(productId));

        } catch (SQLException e) {

            return errorInterno("No fue posible buscar los registros del producto.",
                    "InventarioController.consultarInventarioPorProducto", e);
        }
    }

    // ===================================================================
    // API de escritura
    // ===================================================================

    // POST /inventario/api/actualizar - Guarda cantidad, descripción y estado (modal "Editar").
    // Ambiente y producto no se reciben porque no se pueden cambiar.
    // Se valida también aquí porque los límites del formulario se pueden saltar desde el navegador.
    // El editor se toma de la sesión, nunca del formulario.

    @PostMapping("/inventario/api/actualizar")
    public ResponseEntity<Map<String, Object>> modificarInventario(
            @RequestParam("inventoryId") long inventoryId,
            @RequestParam("quantity") int quantity,
            @RequestParam(value = "productDescription", required = false) String productDescription,
            @RequestParam("productState") String productState,
            HttpSession session) {

        ResponseEntity<Map<String, Object>> acceso = validarAdministrador(session);

        if (acceso != null) {

            return acceso;
        }

        if (quantity < 1 || quantity > CANTIDAD_MAXIMA) {

            return invalido("La cantidad debe estar entre 1 y " + CANTIDAD_MAXIMA + ".");
        }

        if (productDescription != null && productDescription.length() > DESCRIPCION_MAXIMA) {

            return invalido("La descripción no puede superar los " + DESCRIPCION_MAXIMA + " caracteres.");
        }

        if (!"Buen estado".equals(productState) && !"Mal estado".equals(productState)) {

            return invalido("Elige un estado válido.");
        }

        try {

            nuevoModelo().modificarInventario(
                    inventoryId, usuarioSesion(session), quantity, productDescription, productState);
            return exito("Registro modificado exitosamente");

        } catch (SQLException e) {

            return errorEscritura("No fue posible modificar el registro.",
                    "InventarioController.modificarInventario", e);
        }
    }

    // POST /inventario/api/eliminar - Desactiva el inventario (soft delete) después de confirmar en la modal.

    @PostMapping("/inventario/api/eliminar")
    public ResponseEntity<Map<String, Object>> eliminarInventario(
            @RequestParam("inventoryId") long inventoryId,
            HttpSession session) {

        ResponseEntity<Map<String, Object>> acceso = validarAdministrador(session);

        if (acceso != null) {

            return acceso;
        }

        try {

            nuevoModelo().eliminarInventario(inventoryId, usuarioSesion(session));
            return exito("Registro eliminado exitosamente");

        } catch (SQLException e) {

            return errorEscritura("No fue posible eliminar el registro.",
                    "InventarioController.eliminarInventario", e);
        }
    }

    // ===================================================================
    // Apoyo
    // ===================================================================

    // Traduce cada Object[] del modelo (orden fijo de InventarioModel.leerInventario)
    // a un objeto JSON con nombres legibles para inventario.js.

    private ResponseEntity<Map<String, Object>> respuestaInventarios(ArrayList<Object[]> filas) {

        List<Map<String, Object>> inventarios = new ArrayList<>();

        for (Object[] fila : filas) {

            Map<String, Object> inventario = new LinkedHashMap<>();
            inventario.put("inventoryId", fila[0]);
            inventario.put("createdByUserId", fila[1]);
            inventario.put("createdByUserName", fila[2]);
            inventario.put("updatedByUserId", fila[3]);
            inventario.put("updatedByUserName", fila[4]);
            inventario.put("ambienteId", fila[5]);
            inventario.put("productId", fila[6]);
            inventario.put("productName", fila[7]);
            inventario.put("productType", fila[8]);
            inventario.put("quantity", fila[9]);
            inventario.put("productDescription", fila[10]);
            inventario.put("productState", fila[11]);
            inventario.put("createdAt", fila[12]);
            inventario.put("updatedAt", fila[13]);
            inventarios.add(inventario);
        }

        return respuesta("Búsqueda realizada correctamente", "inventarios", inventarios);
    }
}
