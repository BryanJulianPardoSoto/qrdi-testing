package qrdi.java.controllers;

import java.sql.SQLException;
import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.Map;

import org.springframework.beans.factory.annotation.Value;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.stereotype.Controller;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestParam;

import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpServletResponse;
import jakarta.servlet.http.HttpSession;
import qrdi.java.errores.RegistroErrores;
import qrdi.java.models.LoginModel;
import qrdi.java.models.Rol;
import qrdi.java.security.LaravelSessionBridge;

/**
 * Controlador del login. Migración de IngresoController (qrdi.php).
 *
 * ============================================================================
 * ¿CÓMO SE COMUNICA CON EL JAVASCRIPT (login.js)?
 * ============================================================================
 * El navegador llama a estos endpoints por fetch() y espera SIEMPRE un JSON
 * con las mismas claves que devolvía Laravel:
 *
 *   POST /inicio_sesion        (form-data: correo, contraseña)
 *      -> { success, message, requiresRoleSelection, role, roles }
 *         - success=false            -> login.js muestra "message" en la alerta
 *         - requiresRoleSelection=true-> login.js muestra el <select> con "roles"
 *         - requiresRoleSelection=false-> login.js redirige según "role"
 *
 *   POST /inicio_sesion/rol    (JSON: { rol_id })
 *      -> { success, message, role }
 *         - success=true -> login.js redirige según "role"
 *
 *   POST /cerrar-sesion        -> redirige a "/" (el login)
 *
 * ============================================================================
 * ¿CÓMO SE COMUNICA CON LARAVEL?
 * ============================================================================
 * Java y Laravel comparten la MISMA base de datos y la MISMA sesión:
 *
 *   1. Al autenticar, este controlador llama a sessionBridge.crearSesionLaravel(),
 *      que pide por HTTP al endpoint interno `/_puente/sesion` de Laravel
 *      (protegido con QRDI_BRIDGE_TOKEN) crear la sesión con user_id y
 *      user_role, y reenvía al navegador la cookie `laravel-session` cifrada.
 *   2. Cuando login.js redirige a un dashboard de Laravel (puerto 8000),
 *      el navegador envía esa cookie y Laravel reconoce la sesión
 *      (middleware VerificarSesionn / VerificarPermiso).
 *   3. Al cerrar sesión, sessionBridge.cerrarSesionLaravel() pide a Laravel
 *      invalidar esa sesión y expira la cookie, así Laravel también cierra
 *      la sesión.
 * ============================================================================
 */

@Controller
public class LoginController {



    // Configuración de la conexión a la base de datos y la sesión de Laravel

    @Value("${spring.datasource.url}")
    private String url;        // jdbc:mysql://127.0.0.1:3306/qrdi

    @Value("${spring.datasource.username}")
    private String usuarioBd;  // p. ej. root

    @Value("${spring.datasource.password:}")
    private String claveBd;    // contraseña de MySQL

    private final LaravelSessionBridge sessionBridge; // Puente que escribe/lee la sesión de Laravel (tabla sessions + cookie)




    public LoginController(LaravelSessionBridge sessionBridge) {

        this.sessionBridge = sessionBridge;
    }

    // GET llamada al index principal — muestra la página de login principal (la vista "ingreso"). //

    @GetMapping("/")
    public String login() {

        return "ingreso";

    }

    /** POST /inicio_sesion — valida correo y contraseña. */

    @PostMapping("/inicio_sesion")

    public ResponseEntity<Map<String, Object>> iniciarSesion(
        
            @RequestParam("correo") String correo,
            @RequestParam("contraseña") String contrasena,

            HttpSession session,
            HttpServletRequest request,
            HttpServletResponse response
        
        ) {
        
        // Instanciación de clase Modelo:

        LoginModel ingreso = nuevoModelo();

        // Llevar al modelo el correo y contraseña ingresados desde el formulario de login.

        ingreso.inicializarLogin(correo, contrasena);

        Object resultado; // declarar variable

        try {

            resultado = ingreso.iniciarSesion(); // Se retorna una array con el Id de usuario y su rol/roles

        } catch (SQLException e) {

            // excepciones SQL que se produzcan al validar credenciales,roles

            return errorInterno(
                
                "No fue posible iniciar sesión en este momento. Inténtelo más tarde.",
                "LoginController.iniciarSesion", e);
        }

        // Si el modelo devuelve null, la tabla de usuarios estaba vacía y se creó el administrador inicial.
        // Se informa para que no se confunda con una contraseña incorrecta.

        if (resultado == null) {

            return error("No existen usuarios registrados. Se creó el usuario administrador inicial. Consulte al responsable del sistema.",
                    HttpStatus.UNAUTHORIZED);
        }

        // Si NO es ArrayList => es un mensaje de validación para el usuario (String)

        if (!(resultado instanceof ArrayList)) {

            return error((String) resultado, HttpStatus.UNAUTHORIZED); // Respuestas de servidor a Javascript
        }

        // Se crea un objeto con el id y los roles del usurio

        ArrayList<Object> datos = (ArrayList<Object>) resultado;

        // Se extraen los datos del objeto

        int userId = (int) datos.get(0);
        ArrayList<Rol> roles = (ArrayList<Rol>) datos.get(1);

        // Si el usurio solo tiene 1 rol el ingreso es directo sin mostrar lista seleccionable

        if (roles.size() == 1) {

            int rolId = roles.get(0).getRolId();

            if (!registrarSesion(session, request, response, userId, rolId)) {

                return error(

                    "No fue posible conectar con el servidor principal. Inténtelo de nuevo.",

                        HttpStatus.BAD_GATEWAY
                    );
            }

            Map<String, Object> body = baseExito("Inicio de sesión exitoso");
            body.put("requiresRoleSelection", false);
            body.put("role", rolId);
            
            // Envia la respuesta a JavaScript para realizar la redirección.

            return ResponseEntity.ok(body);
        }

        // Varios roles -> pedir al usuario que elija (se guarda el id pendiente)

        session.setAttribute("pending_user_id", userId);

        Map<String, Object> body = baseExito("Seleccione el rol con el que desea ingresar");

        body.put("requiresRoleSelection", true);
        body.put("roles", roles);
        body.put("role", null);

        // Envia la respuesta a JavaScript para realizar la redirección.

        return ResponseEntity.ok(body);
    }

    /** POST /inicio_sesion/rol — confirma el rol elegido cuando hay varios. */

    @PostMapping("/inicio_sesion/rol")

    public ResponseEntity<Map<String, Object>> seleccionarRol(

            // Request Body hace referencia al cuerpo de la solicitud HTTP de origen.

            @RequestBody(required = false) Map<String, Object> body,
            HttpSession session,
            HttpServletRequest request,
            HttpServletResponse response) {

        Integer rolId = extraerRolId(body);

                // Protección del controlador en caso se forme mal la petición.

        if (rolId == null) {

            return error("El campo rol_id es obligatorio y debe ser un número entero.",

                    HttpStatus.UNPROCESSABLE_ENTITY);
        }

        // Se valida que exista un pending_user_id en sesión. Este atributo se crea solo cuando
        // el usuario completó el primer login (POST /inicio_sesion) con múltiples roles pendientes.
        // Si es nulo, significa que la sesión expiró o el usuario intentó acceder sin
        // haber iniciado sesión primero (protección contra acceso no autorizado).

        Object pendingUserId = session.getAttribute("pending_user_id");

        if (pendingUserId == null) {

            return error("La sesión de selección de rol expiró. Inicie sesión nuevamente.",
                    HttpStatus.UNAUTHORIZED);

        }

        int userId = (Integer) pendingUserId;

        LoginModel ingreso = nuevoModelo();
        Object resultado;

        try {

            // se valida que el usuario tiene asignado el rol seleccionado en la base de datos:

            resultado = ingreso.seleccionarRol(userId, rolId);

        } catch (SQLException e) {

            return errorInterno(
                
                "No fue posible ingresar con el rol seleccionado. Inténtelo más tarde.",
                "LoginController.seleccionarRol", e);
        }

        // Si el modelo retorna un Rol, el rol seleccionado es válido.

        if (resultado instanceof Rol rol) {

            // Se registra la sesión en Java y Laravel con el usuario y rol validados.

            if (!registrarSesion(session, request, response, userId, rol.getRolId())) {

                return error("No fue posible conectar con el servidor principal. Inténtelo de nuevo.",

                        HttpStatus.BAD_GATEWAY);
            }

            // Se arma la respuesta exitosa.

            Map<String, Object> respuesta = baseExito("Inicio de sesión exitoso");

            // Se agrega el rol seleccionado a la respuesta para que el cliente lo use.

            respuesta.put("role", rol.getRolId());
            return ResponseEntity.ok(respuesta);
        }

        // Si resultado no es Rol, es un String con el mensaje de error del modelo.

        return error((String) resultado, HttpStatus.UNAUTHORIZED);
    }

    //POST /cerrar-sesion — cierra la sesión de Java y la de Laravel. //

    @PostMapping("/cerrar-sesion")

    public String cerrarSesion(HttpServletRequest request, HttpServletResponse response) {
        sessionBridge.cerrarSesionLaravel(request, response);

        HttpSession session = request.getSession(false);
        if (session != null) {
            session.invalidate();
        }
        return "redirect:/";
    }

    private LoginModel nuevoModelo() {

        LoginModel modelo = new LoginModel();
        modelo.configurarConexion(url, usuarioBd, claveBd);
        return modelo;

    }

    private boolean registrarSesion(HttpSession session, HttpServletRequest request,

        HttpServletResponse response, int userId, int rolId
    
    ) {

        session.setAttribute("user_id", userId);
        session.setAttribute("user_role", rolId);
        session.removeAttribute("pending_user_id");

        return sessionBridge.crearSesionLaravel(userId, rolId, request, response);

    }

    // Arma el JSON base de una respuesta exitosa.

    private Map<String, Object> baseExito(String mensaje) {

        Map<String, Object> body = new LinkedHashMap<>();
        body.put("success", true);
        body.put("message", mensaje);
        return body;

    }

    
    private ResponseEntity<Map<String, Object>> error(String mensaje, HttpStatus estado) {

        Map<String, Object> body = new LinkedHashMap<>();
        body.put("success", false);
        body.put("message", mensaje);
        body.put("role", null);
        return ResponseEntity.status(estado).body(body);

    }

    // Registra el detalle técnico para /logerrores y responde solo un mensaje genérico con el código.

    private ResponseEntity<Map<String, Object>> errorInterno(String mensaje, String origen, Exception e) {

        String id = RegistroErrores.registrar(origen, e);
        ResponseEntity<Map<String, Object>> respuesta =
                error(RegistroErrores.mensajeUsuario(mensaje, id), HttpStatus.INTERNAL_SERVER_ERROR);
        respuesta.getBody().put("errorId", id);
        return respuesta;
    }

    private Integer extraerRolId(Map<String, Object> body) {

        if (body == null) {
            return null;
        }
        Object rolId = body.get("rol_id");
        if (rolId instanceof Number numero) {
            return numero.intValue();
        }
        if (rolId instanceof String texto) {
            try {
                return Integer.valueOf(texto.trim());
            } catch (NumberFormatException e) {
                return null;
            }
        }
        return null;
    }
}
