package qrdi.java.errores;

import java.nio.file.Path;

import org.springframework.beans.factory.annotation.Value;
import org.springframework.context.annotation.Configuration;

// Pasa a RegistroErrores las rutas de los archivos definidas en application.properties.
@Configuration
public class RegistroErroresConfig {

    public RegistroErroresConfig(
            @Value("${qrdi.errores.archivo:logs/errores.log}") String archivoJava,
            @Value("${qrdi.errores.archivo-laravel:../qrdi.php/storage/logs/errores.log}") String archivoLaravel) {

        RegistroErrores.configurar(Path.of(archivoJava), Path.of(archivoLaravel));
    }
}
