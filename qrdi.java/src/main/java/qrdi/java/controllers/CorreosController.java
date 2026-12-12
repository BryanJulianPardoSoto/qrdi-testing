package qrdi.java.controllers;

import java.security.SecureRandom;
import java.sql.SQLException;
import java.util.Base64;
import java.util.Locale;
import org.springframework.beans.factory.annotation.Value;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.security.crypto.bcrypt.BCryptPasswordEncoder;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestParam;
import org.springframework.web.bind.annotation.RestController;

import jakarta.mail.internet.AddressException;
import jakarta.mail.internet.InternetAddress;
import jakarta.servlet.http.HttpSession;
import qrdi.java.errores.RegistroErrores;
import qrdi.java.models.CorreosModel;

@RestController

public class CorreosController {

    private final SecureRandom aleatorio = new SecureRandom();
    private final BCryptPasswordEncoder passwordEncoder = new BCryptPasswordEncoder(12);

    @Value("${spring.datasource.url}")
    private String url;
    @Value("${spring.datasource.username}")
    private String usuarioBd;
    @Value("${spring.datasource.password:}")
    private String claveBd;

    CorreosModel nuevoModelo() {

        CorreosModel modelo = new CorreosModel();
        modelo.configurarConexion(url, usuarioBd, claveBd);
        return modelo;
    }

    private void limpiarRecuperacion(HttpSession session) {

        session.removeAttribute("recuperacion_correo");
        session.removeAttribute("recuperacion_token");
        session.removeAttribute("recuperacion_intentos");
    }

    // El primer modal entrega el correo; el modelo busca al usuario, registra
    // el código y envía el mensaje con su nombre.
    @PostMapping("/recuperar_contrasena")

    public ResponseEntity<String> recuperarContrasena(

            @RequestParam(value = "correo", required = false) String correo, HttpSession session) {

        limpiarRecuperacion(session);

        if (correo == null || correo.isBlank() || correo.trim().length() > 100) {

            return ResponseEntity.badRequest().body("Ingrese un correo electrónico válido.");
        }
        correo = correo.trim();

        try {

            InternetAddress direccion = new InternetAddress(correo, true);

            direccion.validate();

            if (!correo.equals(direccion.getAddress()) || !correo.contains("@")) {

                return ResponseEntity.badRequest().body("Ingrese un correo electrónico válido.");
            }

            CorreosModel modelo = nuevoModelo();
            modelo.inicializarUsuario(correo);

            String[] usuario = modelo.CorrreoSolicitado();

            if (usuario != null) {

                String codigo = String.format(Locale.ROOT, "%06d", aleatorio.nextInt(1000000));
                modelo.insertarToken(Integer.parseInt(usuario[0]), codigo);
                modelo.EnviarCorreo(usuario[1], usuario[2], codigo);
            }

            session.setAttribute("recuperacion_correo", correo);
            session.setAttribute("recuperacion_intentos", 0);

            return ResponseEntity.ok("Si el correo está registrado, recibirás un código de recuperación.");

        } catch (AddressException exception) {

            return ResponseEntity.badRequest().body("Ingrese un correo electrónico válido.");

        } catch (SQLException | IllegalStateException exception) {

            String id = RegistroErrores.registrar("CorreosController.recuperarContrasena", exception);

            return ResponseEntity.status(HttpStatus.SERVICE_UNAVAILABLE)
                    .body(RegistroErrores.mensajeUsuario("No fue posible iniciar la recuperación. Inténtelo más tarde.", id));
        }
    }

    // El token de autorización permanece en la sesión, no se envía al navegador.

    @PostMapping("/recuperar_contrasena/verificar")

    public ResponseEntity<String> verificarCodigo(

            @RequestParam(value = "codigo", required = false) String codigo, HttpSession session) {

        String correo = (String) session.getAttribute("recuperacion_correo");

        if (correo == null || session.getAttribute("recuperacion_token") != null) {

            return ResponseEntity.badRequest().body("Solicite un nuevo código de recuperación.");
        }
        if (codigo == null || !codigo.matches("[0-9]{6}")) {

            return ResponseEntity.badRequest().body("Ingrese un código de seis dígitos.");
        }
        try {

            byte[] bytes = new byte[32];
            aleatorio.nextBytes(bytes);
            String token = Base64.getUrlEncoder().withoutPadding().encodeToString(bytes);

            if (nuevoModelo().verificarCodigo(correo, codigo, token)) {

                session.setAttribute("recuperacion_token", token);
                return ResponseEntity.ok("Código verificado.");
            }

            Object intentosGuardados = session.getAttribute("recuperacion_intentos");

            if (!(intentosGuardados instanceof Integer)) {

                return ResponseEntity.badRequest().body("Solicite un nuevo código de recuperación.");
            }

            int intentos = (int) intentosGuardados + 1;

            if (intentos >= 5) {

                limpiarRecuperacion(session);
                return ResponseEntity.badRequest().body("Demasiados intentos. Solicite un nuevo código.");
            }

            session.setAttribute("recuperacion_intentos", intentos);

            return ResponseEntity.badRequest().body("El código es incorrecto o ha vencido.");

        } catch (SQLException exception) {

            String id = RegistroErrores.registrar("CorreosController.verificarCodigo", exception);
            return ResponseEntity.status(HttpStatus.SERVICE_UNAVAILABLE)
                    .body(RegistroErrores.mensajeUsuario("No fue posible verificar el código. Inténtelo más tarde.", id));
        }
    }

    // El último modal envía la contraseña; el procedimiento consume el token
    // verificado y guarda el hash compatible con el inicio de sesión.

    @PostMapping("/recuperar_contrasena/cambiar")

    public ResponseEntity<String> cambiarContrasena(

        @RequestParam(value = "contrasena", required = false) String contrasena, HttpSession session) {

        String token = (String) session.getAttribute("recuperacion_token");

        if (token == null) {

            return ResponseEntity.badRequest().body("Verifique un código de recuperación primero.");
        }
        
        if (contrasena == null || contrasena.length() < 8 || contrasena.length() > 12

                || !contrasena.matches(".*[A-Z].*") || !contrasena.matches(".*[a-z].*")
                || !contrasena.matches(".*[0-9].*") || !contrasena.matches(".*[^A-Za-z0-9].*")) {

            return ResponseEntity.badRequest().body(
                
                    "La contraseña debe tener entre 8 y 12 caracteres, mayúscula, minúscula, número y símbolo.");
        }

        try {
            
            if (!nuevoModelo().actualizarContrasena(token, passwordEncoder.encode(contrasena))) {
                limpiarRecuperacion(session);
                return ResponseEntity.badRequest().body("La recuperación venció. Solicite un nuevo código.");
            }
            limpiarRecuperacion(session);
            return ResponseEntity.ok("Contraseña actualizada. Ya puede iniciar sesión.");
        } catch (SQLException exception) {
            String id = RegistroErrores.registrar("CorreosController.cambiarContrasena", exception);
            return ResponseEntity.status(HttpStatus.SERVICE_UNAVAILABLE)
                    .body(RegistroErrores.mensajeUsuario("No fue posible cambiar la contraseña. Inténtelo más tarde.", id));
        }
    }
}
