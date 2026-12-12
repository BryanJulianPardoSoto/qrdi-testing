package qrdi.java.controllers;

import java.sql.SQLException;
import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;

import org.springframework.http.ResponseEntity;
import org.springframework.stereotype.Controller;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestParam;

import jakarta.servlet.http.HttpSession;
import qrdi.java.models.ProductosModel;

// Controlador del catálogo de productos (modal "Catálogo de productos" de la vista de inventario).
// Hereda de InventarioBaseController la conexión, la validación de sesión y las respuestas JSON.
// Rutas: /inventario/api/productos/...

@Controller
public class ProductosController extends InventarioBaseController {

    // Tipos de producto permitidos por la lógica de negocio. Se envían a inventario.js para
    // llenar el select del catálogo y se validan al guardar un producto.
    // Para agregar un tipo nuevo basta con añadirlo aquí.

    static final List<String> TIPOS_PRODUCTO = List.of("Mobiliario", "Tecnología");

    // Límites de la tabla PRODUCTS.

    private static final int NOMBRE_MAXIMO = 50;
    private static final int DESCRIPCION_MAXIMA = 80;

    // Crea el modelo del catálogo configurado para esta solicitud HTTP.

    private ProductosModel nuevoModelo() {

        return configurar(new ProductosModel());
    }

    // GET /inventario/api/productos - Catálogo completo y tipos permitidos.
    // inventario.js lo usa en la modal del catálogo, en el filtro por producto y en el filtro por tipo.

    @GetMapping("/inventario/api/productos")
    public ResponseEntity<Map<String, Object>> consultarProductos(HttpSession session) {

        ResponseEntity<Map<String, Object>> acceso = validarAdministrador(session);

        if (acceso != null) {

            return acceso;
        }

        try {

            ArrayList<Map<String, Object>> productos = new ArrayList<>();

            for (Object[] producto : nuevoModelo().consultarProductos()) {

                Map<String, Object> productoJson = new LinkedHashMap<>();
                productoJson.put("productId", producto[0]);
                productoJson.put("productName", producto[1]);
                productoJson.put("productType", producto[2]);
                productoJson.put("productDescription", producto[3]);
                productoJson.put("pairGroup", producto[4]);
                productos.add(productoJson);
            }

            return ResponseEntity.ok(Map.of(
                    "success", true,
                    "message", "Productos cargados correctamente",
                    "productos", productos,
                    "tipos", TIPOS_PRODUCTO));

        } catch (SQLException e) {

            return errorInterno("No fue posible cargar los productos.",
                    "ProductosController.consultarProductos", e);
        }
    }

    // POST /inventario/api/productos/registrar - Agrega un producto al catálogo.

    @PostMapping("/inventario/api/productos/registrar")
    public ResponseEntity<Map<String, Object>> registrarProducto(
            @RequestParam(value = "productName", required = false) String productName,
            @RequestParam(value = "productType", required = false) String productType,
            @RequestParam(value = "productDescription", required = false) String productDescription,
            HttpSession session) {

        ResponseEntity<Map<String, Object>> acceso = validarAdministrador(session);

        if (acceso != null) {

            return acceso;
        }

        ResponseEntity<Map<String, Object>> validacion =
                validarProducto(productName, productType, productDescription);

        if (validacion != null) {

            return validacion;
        }

        try {

            nuevoModelo().registrarProducto(productName.trim(), productType.trim(), productDescription);
            return exito("Producto agregado al catálogo");

        } catch (SQLException e) {

            return errorEscritura("No fue posible agregar el producto.",
                    "ProductosController.registrarProducto", e);
        }
    }

    // POST /inventario/api/productos/actualizar - Modifica nombre, tipo y descripción de un producto.

    @PostMapping("/inventario/api/productos/actualizar")
    public ResponseEntity<Map<String, Object>> modificarProducto(
            @RequestParam(value = "productId", required = false) Long productId,
            @RequestParam(value = "productName", required = false) String productName,
            @RequestParam(value = "productType", required = false) String productType,
            @RequestParam(value = "productDescription", required = false) String productDescription,
            HttpSession session) {

        ResponseEntity<Map<String, Object>> acceso = validarAdministrador(session);

        if (acceso != null) {

            return acceso;
        }

        if (productId == null || productId < 1) {

            return invalido("Elige un producto válido.");
        }

        ResponseEntity<Map<String, Object>> validacion =
                validarProducto(productName, productType, productDescription);

        if (validacion != null) {

            return validacion;
        }

        try {

            nuevoModelo().modificarProducto(productId, productName.trim(), productType.trim(), productDescription);
            return exito("Producto actualizado");

        } catch (SQLException e) {

            return errorEscritura("No fue posible actualizar el producto.",
                    "ProductosController.modificarProducto", e);
        }
    }

    // Aplica los límites de la tabla PRODUCTS y la lista TIPOS_PRODUCTO para responder
    // un mensaje claro antes de que MySQL rechace o recorte el valor. Retorna null si todo es válido.

    private ResponseEntity<Map<String, Object>> validarProducto(
            String productName, String productType, String productDescription) {

        if (productName == null || productName.isBlank() || productName.trim().length() > NOMBRE_MAXIMO) {

            return invalido("El nombre es obligatorio y puede tener hasta " + NOMBRE_MAXIMO + " caracteres.");
        }

        if (productType == null || !TIPOS_PRODUCTO.contains(productType.trim())) {

            return invalido("Elige un tipo de producto válido.");
        }

        if (productDescription != null && productDescription.length() > DESCRIPCION_MAXIMA) {

            return invalido("La descripción no puede superar los " + DESCRIPCION_MAXIMA + " caracteres.");
        }

        return null;
    }
}
