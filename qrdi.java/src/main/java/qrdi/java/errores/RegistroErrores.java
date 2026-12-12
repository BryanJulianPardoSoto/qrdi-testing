package qrdi.java.errores;

import java.io.IOException;
import java.io.PrintWriter;
import java.io.StringWriter;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.StandardOpenOption;
import java.sql.SQLException;
import java.time.OffsetDateTime;
import java.time.format.DateTimeFormatter;
import java.util.ArrayList;
import java.util.Comparator;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.UUID;

import org.slf4j.Logger;
import org.slf4j.LoggerFactory;
import org.springframework.web.context.request.RequestContextHolder;
import org.springframework.web.context.request.ServletRequestAttributes;

import jakarta.servlet.http.HttpServletRequest;
import tools.jackson.databind.json.JsonMapper;

// Registro técnico de errores para desarrolladores.
//
// Los controladores NO deben enviar e.getMessage() al navegador: llaman a registrar(),
// que guarda el detalle completo (mensaje SQL, SQLSTATE, traza, ruta) en un archivo
// JSON por línea y devuelve un código corto. Ese código sí se muestra al usuario para
// que pueda reportarlo, y el desarrollador lo busca en la vista /logerrores.
//
// Laravel escribe en su propio archivo (qrdi.php/storage/logs/errores.log) con el mismo
// formato, de modo que /logerrores muestra los errores de ambos sistemas.
//
// Es una clase estática porque los controladores y modelos se instancian también con
// "new" en las pruebas; RegistroErroresConfig ajusta las rutas al iniciar Spring.
public final class RegistroErrores {

    private static final Logger LOG = LoggerFactory.getLogger(RegistroErrores.class);
    private static final JsonMapper JSON = JsonMapper.builder().build();
    private static final int MAX_TRAZA = 6000;
    private static final int MAX_LINEAS_POR_ARCHIVO = 2000;

    private static volatile Path archivoJava = Path.of("logs", "errores.log");
    private static volatile Path archivoLaravel = Path.of("..", "qrdi.php", "storage", "logs", "errores.log");

    private RegistroErrores() {
    }

    static void configurar(Path java, Path laravel) {
        archivoJava = java;
        archivoLaravel = laravel;
    }

    // Guarda el error y devuelve el código que se le muestra al usuario.
    public static String registrar(String origen, Throwable error) {

        String id = UUID.randomUUID().toString().substring(0, 8).toUpperCase();

        Map<String, Object> entrada = new LinkedHashMap<>();
        entrada.put("id", id);
        entrada.put("fecha", OffsetDateTime.now().format(DateTimeFormatter.ISO_OFFSET_DATE_TIME));
        entrada.put("sistema", "java");
        entrada.put("origen", origen);

        HttpServletRequest solicitud = solicitudActual();
        entrada.put("metodo", solicitud == null ? null : solicitud.getMethod());
        entrada.put("ruta", solicitud == null ? null : solicitud.getRequestURI());

        entrada.put("tipo", error == null ? null : error.getClass().getName());
        entrada.put("codigo", error instanceof SQLException sql ? sql.getSQLState() : null);
        entrada.put("mensaje", error == null ? null : error.getMessage());
        entrada.put("traza", traza(error));

        LOG.error("[{}] Error en {}", id, origen, error);

        try {
            escribir(JSON.writeValueAsString(entrada));
        } catch (RuntimeException | IOException e) {
            LOG.warn("No se pudo escribir en el registro de errores {}", archivoJava, e);
        }

        return id;
    }

    // Texto para el usuario: mensaje genérico + código para reportar el fallo.
    public static String mensajeUsuario(String mensaje, String id) {
        return mensaje + " Código de error: " + id;
    }

    // Lee los errores de Java y Laravel, del más reciente al más antiguo.
    public static List<Map<String, Object>> leer() {

        List<Map<String, Object>> errores = new ArrayList<>();
        leerArchivo(archivoJava, errores);
        leerArchivo(archivoLaravel, errores);

        errores.sort(Comparator.comparing(
                (Map<String, Object> e) -> String.valueOf(e.getOrDefault("fecha", ""))).reversed());
        return errores;
    }

    public static Path archivoJava() {
        return archivoJava.toAbsolutePath().normalize();
    }

    public static Path archivoLaravel() {
        return archivoLaravel.toAbsolutePath().normalize();
    }

    private static synchronized void escribir(String linea) throws IOException {

        Path padre = archivoJava.toAbsolutePath().getParent();
        if (padre != null) {
            Files.createDirectories(padre);
        }
        Files.writeString(archivoJava, linea + System.lineSeparator(), StandardCharsets.UTF_8,
                StandardOpenOption.CREATE, StandardOpenOption.APPEND);
    }

    @SuppressWarnings("unchecked")
    private static void leerArchivo(Path archivo, List<Map<String, Object>> destino) {

        if (!Files.isReadable(archivo)) {
            return;
        }

        try {
            List<String> lineas = Files.readAllLines(archivo, StandardCharsets.UTF_8);
            int inicio = Math.max(0, lineas.size() - MAX_LINEAS_POR_ARCHIVO);

            for (String linea : lineas.subList(inicio, lineas.size())) {
                if (linea.isBlank()) {
                    continue;
                }
                try {
                    destino.add(JSON.readValue(linea, LinkedHashMap.class));
                } catch (RuntimeException e) {
                    // Línea dañada o escrita a medias: se muestra cruda para no perderla.
                    Map<String, Object> cruda = new LinkedHashMap<>();
                    cruda.put("sistema", "desconocido");
                    cruda.put("mensaje", linea);
                    destino.add(cruda);
                }
            }
        } catch (IOException e) {
            LOG.warn("No se pudo leer el registro de errores {}", archivo, e);
        }
    }

    private static HttpServletRequest solicitudActual() {

        if (RequestContextHolder.getRequestAttributes() instanceof ServletRequestAttributes atributos) {
            return atributos.getRequest();
        }
        return null;
    }

    private static String traza(Throwable error) {

        if (error == null) {
            return null;
        }
        StringWriter texto = new StringWriter();
        error.printStackTrace(new PrintWriter(texto));
        String traza = texto.toString();
        return traza.length() > MAX_TRAZA ? traza.substring(0, MAX_TRAZA) + "\n..." : traza;
    }
}
