package qrdi.java.config;

import org.springframework.boot.EnvironmentPostProcessor;
import org.springframework.core.env.ConfigurableEnvironment;
import org.springframework.core.env.MapPropertySource;
import org.springframework.core.env.StandardEnvironment;

import java.io.IOException;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.HashMap;
import java.util.Map;

/**
 * Lee el archivo .env de Laravel (qrdi.php/.env) y expone sus valores como
 * propiedades de Spring, para que la base de datos y el APP_KEY se
 * parametricen en UN SOLO lugar.
 *
 * Mapeo:
 *   DB_HOST/DB_PORT/DB_DATABASE -> spring.datasource.url
 *   DB_USERNAME/DB_PASSWORD     -> spring.datasource.username/password
 *   APP_KEY                     -> qrdi.laravel.app-key
 *   APP_NAME                    -> qrdi.laravel.session-cookie-name (slug + "-session")
 *   SESSION_LIFETIME            -> qrdi.laravel.session-lifetime-minutes
 *
 * La ruta del .env se puede cambiar con la propiedad/variable de entorno
 * QRDI_LARAVEL_ENV_FILE (por defecto "../qrdi.php/.env" relativo a qrdi.java).
 * Las variables de entorno reales del sistema siempre tienen prioridad.
 */
public class LaravelEnvEnvironmentPostProcessor implements EnvironmentPostProcessor {

    private static final String ENV_FILE_PROPERTY = "QRDI_LARAVEL_ENV_FILE";
    private static final String DEFAULT_ENV_FILE = "../qrdi.php/.env";
    private static final String SOURCE_NAME = "laravelDotEnv";

    @Override
    public void postProcessEnvironment(ConfigurableEnvironment environment,
                                       org.springframework.boot.SpringApplication application) {
        String configured = environment.getProperty(ENV_FILE_PROPERTY);
        if (configured == null || configured.isBlank()) {
            configured = System.getenv(ENV_FILE_PROPERTY);
        }
        Path envPath = Path.of(configured != null && !configured.isBlank() ? configured : DEFAULT_ENV_FILE);
        if (!envPath.isAbsolute()) {
            envPath = Path.of(System.getProperty("user.dir")).resolve(envPath).normalize();
        }

        if (!Files.exists(envPath)) {
            System.out.println("[QRDI] No se encontró el .env de Laravel en " + envPath
                    + " — se usan los valores de application.properties");
            return;
        }

        Map<String, String> dotEnv = parse(envPath);
        Map<String, Object> props = new HashMap<>();

        String host = dotEnv.getOrDefault("DB_HOST", "127.0.0.1");
        String port = dotEnv.getOrDefault("DB_PORT", "3306");
        String database = dotEnv.getOrDefault("DB_DATABASE", "qrdi");
        props.put("spring.datasource.url",
                "jdbc:mysql://" + host + ":" + port + "/" + database
                        + "?useSSL=false&serverTimezone=America/Bogota&allowPublicKeyRetrieval=true");
        props.put("spring.datasource.username", dotEnv.getOrDefault("DB_USERNAME", "root"));
        props.put("spring.datasource.password", dotEnv.getOrDefault("DB_PASSWORD", "0000"));

        String appName = dotEnv.getOrDefault("APP_NAME", "Laravel");
        props.put("qrdi.laravel.session-cookie-name", slug(appName) + "-session");

        // Token compartido del puente de sesión (controlador a controlador)
        String bridgeToken = dotEnv.get("QRDI_BRIDGE_TOKEN");
        if (bridgeToken != null && !bridgeToken.isBlank()) {
            props.put("qrdi.laravel.bridge-token", bridgeToken);
        }

        // URL base de Laravel: deriva del APP_URL (p. ej. http://localhost:8000)
        String appUrl = dotEnv.get("APP_URL");
        if (appUrl != null && !appUrl.isBlank()) {
            props.put("qrdi.laravel.url", appUrl);
        }

        // Después de "systemEnvironment": las variables de entorno reales ganan;
        // estos valores ganan sobre application.properties.
        environment.getPropertySources().addAfter(
                StandardEnvironment.SYSTEM_ENVIRONMENT_PROPERTY_SOURCE_NAME,
                new MapPropertySource(SOURCE_NAME, props));

        System.out.println("[QRDI] Config de Laravel cargada desde " + envPath
                + " (BD=" + database + "@" + host + ":" + port
                + ", cookie=" + props.get("qrdi.laravel.session-cookie-name") + ")");
    }

    private Map<String, String> parse(Path envPath) {
        Map<String, String> values = new HashMap<>();
        try {
            for (String line : Files.readAllLines(envPath, StandardCharsets.UTF_8)) {
                String trimmed = line.trim();
                if (trimmed.isEmpty() || trimmed.startsWith("#")) {
                    continue;
                }
                int equals = trimmed.indexOf('=');
                if (equals <= 0) {
                    continue;
                }
                String key = trimmed.substring(0, equals).trim();
                String value = trimmed.substring(equals + 1).trim();
                if (value.length() >= 2 && value.startsWith("\"") && value.endsWith("\"")) {
                    value = value.substring(1, value.length() - 1);
                }
                values.put(key, value);
            }
        } catch (IOException e) {
            System.out.println("[QRDI] No se pudo leer " + envPath + ": " + e.getMessage());
        }
        return values;
    }

    /** Equivalente a Str::slug() de Laravel para el nombre de la cookie de sesión. */
    private String slug(String value) {
        return value.toLowerCase()
                .replaceAll("[^a-z0-9]+", "-")
                .replaceAll("^-+|-+$", "");
    }
}
