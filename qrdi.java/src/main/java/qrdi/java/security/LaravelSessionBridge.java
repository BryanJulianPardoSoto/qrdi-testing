package qrdi.java.security;

import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;
import java.util.List;

import org.slf4j.Logger;
import org.slf4j.LoggerFactory;
import org.springframework.beans.factory.annotation.Value;
import org.springframework.stereotype.Service;

import jakarta.servlet.http.Cookie;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpServletResponse;

/**
 * Puente de sesión Java -> Laravel, por comunicación CONTROLADOR A CONTROLADOR.
 *
 * Mucho más simple que cifrar cookies: Java valida las credenciales y luego
 * llama por HTTP a un endpoint interno de Laravel, que crea SU PROPIA sesión
 * y devuelve la cookie `laravel-session` ya lista. Java solo la reenvía al
 * navegador. Laravel se encarga de cifrarla (como siempre lo hace).
 *
 * Seguridad: el endpoint de Laravel solo responde si trae el token compartido
 * QRDI_BRIDGE_TOKEN (definido en qrdi.php/.env), que solo Java conoce.
 */
@Service
public class LaravelSessionBridge {

    private static final Logger log = LoggerFactory.getLogger(LaravelSessionBridge.class);

    private final HttpClient httpClient = HttpClient.newHttpClient();

    // URL base de Laravel (proyecto principal), p. ej. http://localhost:8000
    private final String laravelUrl;

    // Token compartido que solo Java conoce (QRDI_BRIDGE_TOKEN en qrdi.php/.env)
    private final String token;

    // Nombre de la cookie de sesión de Laravel (p. ej. laravel-session)
    private final String cookieName;

    public LaravelSessionBridge(
            @Value("${qrdi.laravel.url:http://localhost:8000}") String laravelUrl,
            @Value("${qrdi.laravel.bridge-token:}") String token,
            @Value("${qrdi.laravel.session-cookie-name:laravel-session}") String cookieName) {
        this.laravelUrl = laravelUrl;
        this.token = token;
        this.cookieName = cookieName;

        if (token == null || token.isBlank()) {
            log.warn("qrdi.laravel.bridge-token está vacío: Laravel NO reconocerá la sesión. "
                    + "Define QRDI_BRIDGE_TOKEN en qrdi.php/.env");
        }
    }

    /**
     * Pide a Laravel que cree la sesión del usuario y reenvía la cookie
     * `laravel-session` resultante al navegador.
     *
     * @return true si Laravel creó la sesión y la cookie quedó reenviada al
     *         navegador; false si el puente falló (sin sesión, Laravel
     *         redirigiría al login, así que el llamador debe avisar al usuario).
     */
    public boolean crearSesionLaravel(int userId, int rolId,
                                      HttpServletRequest request, HttpServletResponse response) {
        try {
            String json = "{\"user_id\":" + userId + ",\"rol_id\":" + rolId + "}";

            HttpRequest peticion = HttpRequest.newBuilder()
                    .uri(URI.create(laravelUrl + "/_puente/sesion"))
                    .header("Content-Type", "application/json")
                    .header("Accept", "application/json")
                    .header("X-QRDI-TOKEN", token)
                    .POST(HttpRequest.BodyPublishers.ofString(json))
                    .build();

            HttpResponse<String> respuesta = httpClient.send(peticion, HttpResponse.BodyHandlers.ofString());

            if (respuesta.statusCode() != 200) {
                log.error("Laravel rechazó la creación de sesión (HTTP {}). "
                        + "Revisa QRDI_BRIDGE_TOKEN en qrdi.php/.env y qrdi.laravel.url ({}).",
                        respuesta.statusCode(), laravelUrl);
                return false;
            }

            // Laravel devuelve la cookie de sesión en Set-Cookie; la reenviamos tal cual
            boolean cookieReenviada = false;
            List<String> cookies = respuesta.headers().allValues("set-cookie");
            for (String setCookie : cookies) {
                if (setCookie.startsWith(cookieName + "=")) {
                    response.addHeader("Set-Cookie", setCookie);
                    cookieReenviada = true;
                }
            }
            if (!cookieReenviada) {
                log.error("Laravel respondió 200 pero sin la cookie '{}': la sesión no llegará al navegador.",
                        cookieName);
            }
            return cookieReenviada;
        } catch (Exception e) {
            log.error("No se pudo crear la sesión de Laravel ({}): {}", laravelUrl, e.getMessage(), e);
            return false;
        }
    }

    /** Pide a Laravel que cierre la sesión asociada a la cookie del navegador. */
    public void cerrarSesionLaravel(HttpServletRequest request, HttpServletResponse response) {
        try {
            String cookieLaravel = leerCookie(request);
            if (cookieLaravel == null) {
                return;
            }

            HttpRequest peticion = HttpRequest.newBuilder()
                    .uri(URI.create(laravelUrl + "/_puente/cerrar"))
                    .header("X-QRDI-TOKEN", token)
                    .header("Cookie", cookieName + "=" + cookieLaravel)
                    .POST(HttpRequest.BodyPublishers.noBody())
                    .build();

            httpClient.send(peticion, HttpResponse.BodyHandlers.ofString());
        } catch (Exception e) {
            log.error("No se pudo cerrar la sesión de Laravel: {}", e.getMessage(), e);
        } finally {
            // Expirar la cookie en el navegador
            Cookie expired = new Cookie(cookieName, "");
            expired.setPath("/");
            expired.setHttpOnly(true);
            expired.setMaxAge(0);
            response.addCookie(expired);
        }
    }

    /** Lee el valor de la cookie de sesión de Laravel que envía el navegador. */
    private String leerCookie(HttpServletRequest request) {
        Cookie[] cookies = request.getCookies();
        if (cookies == null) {
            return null;
        }
        for (Cookie cookie : cookies) {
            if (cookieName.equals(cookie.getName())) {
                return cookie.getValue();
            }
        }
        return null;
    }
}
