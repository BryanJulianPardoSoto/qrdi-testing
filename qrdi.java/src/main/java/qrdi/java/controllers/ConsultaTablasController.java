package qrdi.java.controllers;

// Importar librerias necesarias.

import java.net.URI;
import java.sql.SQLException;
import java.util.Map;
import org.springframework.beans.factory.annotation.Value;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.stereotype.Controller;
import org.springframework.ui.Model;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.RequestParam;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpSession;
import qrdi.java.errores.RegistroErrores;
import qrdi.java.models.ConsultaTablasModel;

@Controller

public class ConsultaTablasController {

    // Inyección de librerias, para establecer valores de base de datos:

    @Value("${spring.datasource.url}")
    private String url;

    @Value("${spring.datasource.username}")
    private String usuarioBd;

    @Value("${spring.datasource.password:}")
    private String claveBd;

    @Value("${qrdi.laravel.url:http://localhost:8000}")
    private String laravelUrl = "http://localhost:8000";

    // Configuración de parametros de base de datos:

    private ConsultaTablasModel nuevoModelo() {

        ConsultaTablasModel modelo = new ConsultaTablasModel();
        modelo.configurarConexion(url, usuarioBd, claveBd);
        return modelo;
    }

    // Redericcionamiento a la vista Consultar Tablas:

    @GetMapping("/consultaTablas")
    public String consultarTablas(HttpSession session, HttpServletRequest request, Model model) {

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
        return "consultaTablasGeneral";
    }

    // Valida si el usuario tiene privilegios de administrador

    @GetMapping("/consultaTablas/api/tablas")
    public ResponseEntity<Map<String, Object>> consultarTablasDisponibles(HttpSession session) {

        ResponseEntity<Map<String, Object>> acceso = validarAdministrador(session);
         

        // Si el acceso no es nulo, significa que el usuario no tiene privilegios de administrador
        // En ese caso, se retorna la respuesta de acceso denegado

        if (acceso != null) {
            
            return acceso;
        }

        // Consulta al modelo y trae los nombres de las tablas:

        try {

            return respuesta("Tablas cargadas correctamente", "tablas",

                    nuevoModelo().consultarTablasDisponibles(), HttpStatus.OK);

        } catch (SQLException e) {

            return errorInterno("No fue posible cargar las tablas.", "ConsultaTablasController.consultarTablasDisponibles", e);
        }
    }

    // 

    @GetMapping("/consultaTablas/api/columnas")
    public ResponseEntity<Map<String, Object>> consultarColumnas(

            @RequestParam(value = "tabla", required = false) String tabla,

            HttpSession session) {

        ResponseEntity<Map<String, Object>> acceso = validarAdministrador(session);

        if (acceso != null) {

            return acceso;
        }

        // En caso de no seleccionar una tabla lanza un error:

        if (tabla == null || tabla.isBlank()) {

            return error("El nombre de la tabla es obligatorio.", HttpStatus.UNPROCESSABLE_CONTENT);
        }

        try {

            var columnas = nuevoModelo().consultarColumnasDinamica(tabla);

            if (columnas == null) {

                return error("La tabla no existe.", HttpStatus.NOT_FOUND);
            }

            return respuesta("Campos cargados correctamente", "columnas", columnas, HttpStatus.OK);

        } catch (SQLException e) {

            return errorInterno("No fue posible cargar los campos.", "ConsultaTablasController.consultarColumnas", e);
        }
    }

    @GetMapping("/consultaTablas/api/consultar")
    public ResponseEntity<Map<String, Object>> consultarValores(

            @RequestParam(value = "tabla", required = false) String tabla,
            @RequestParam(value = "columna", required = false) String columna,
            @RequestParam(value = "valor", required = false) String valor,
            HttpSession session) {

        ResponseEntity<Map<String, Object>> acceso = validarAdministrador(session);

        if (acceso != null) {

            return acceso;
        }

        // Solo la tabla es obligatoria. La columna y el valor son opcionales:
        // sin valor se consulta toda la tabla; sin columna el valor se busca en todas las columnas.

        if (tabla == null || tabla.isBlank()) {

            // Mensaje en lenguaje de usuario, igual que el del formulario.
            return error("Elige qué información quieres ver.", HttpStatus.UNPROCESSABLE_ENTITY);
        }

        if (valor != null && valor.length() > 255) {

            return error("El valor a buscar puede tener hasta 255 caracteres.", HttpStatus.UNPROCESSABLE_ENTITY);
        }

        // Manejo de excepciones con dos posibles errores.

        try {

            return respuesta("Búsqueda realizada correctamente", "resultados",
            
                    nuevoModelo().consultarValores(tabla, columna, valor), HttpStatus.OK);

        } catch (IllegalArgumentException e) {

            HttpStatus estado = e.getMessage().contains("tabla")
                    ? HttpStatus.NOT_FOUND
                    : HttpStatus.UNPROCESSABLE_CONTENT;
        
            return error(e.getMessage(), estado);

        } catch (SQLException e) {

            return errorInterno("No fue posible realizar la búsqueda.", "ConsultaTablasController.consultarValores", e);
        }
    }

    private ResponseEntity<Map<String, Object>> validarAdministrador(HttpSession session) {

        // Validación de la sesión y privilegios de administrador.

        if (session.getAttribute("user_id") == null) {

            // en caso de no contar con una sesión activa, se retorna un error de autorización

            return error("Inicie sesión para continuar.", HttpStatus.UNAUTHORIZED);
        }

        Object rol = session.getAttribute("user_role");

        if (!(rol instanceof Number numero) || numero.intValue() != 1) {

            return error("No tiene permiso para buscar en estas tablas.", HttpStatus.FORBIDDEN);

        }

        return null;
    }

    // Metodo de lanzamiento de respuestas:

    private ResponseEntity<Map<String, Object>> respuesta(

            String mensaje, String clave, Object datos, HttpStatus estado) {

        return ResponseEntity.status(estado).body(Map.of(

                "success", true,
                "message", mensaje,
                clave, datos));
    }

    // Metodo de lanzamiento de errores.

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
