package qrdi.java.errores;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.junit.jupiter.api.Assertions.assertFalse;
import static org.junit.jupiter.api.Assertions.assertTrue;

import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.sql.SQLSyntaxErrorException;
import java.util.List;
import java.util.Map;

import org.junit.jupiter.api.AfterEach;
import org.junit.jupiter.api.Test;
import org.junit.jupiter.api.io.TempDir;

import qrdi.java.controllers.LogErroresController;

class RegistroErroresTest {

    @TempDir
    Path carpeta;

    @AfterEach
    void restaurar() {
        RegistroErrores.configurar(Path.of("logs", "errores.log"),
                Path.of("..", "qrdi.php", "storage", "logs", "errores.log"));
    }

    @Test
    void guardaElDetalleTecnicoYDevuelveSoloElCodigo() {
        RegistroErrores.configurar(carpeta.resolve("java.log"), carpeta.resolve("laravel.log"));

        String id = RegistroErrores.registrar("Prueba.metodo",
                new SQLSyntaxErrorException("PROCEDURE qrdi.NO_EXISTE does not exist", "42000"));
        String mensaje = RegistroErrores.mensajeUsuario("No fue posible consultar.", id);

        assertEquals(8, id.length());
        assertFalse(mensaje.contains("PROCEDURE"));
        assertTrue(mensaje.contains(id));

        List<Map<String, Object>> errores = RegistroErrores.leer();
        assertEquals(1, errores.size());
        assertEquals(id, errores.get(0).get("id"));
        assertEquals("java", errores.get(0).get("sistema"));
        assertEquals("42000", errores.get(0).get("codigo"));
        assertEquals("PROCEDURE qrdi.NO_EXISTE does not exist", errores.get(0).get("mensaje"));
    }

    @Test
    void laApiUneErroresDeJavaYLaravel() throws Exception {
        RegistroErrores.configurar(carpeta.resolve("java.log"), carpeta.resolve("laravel.log"));
        RegistroErrores.registrar("Prueba.java", new IllegalStateException("fallo java"));
        Files.writeString(carpeta.resolve("laravel.log"),
                "{\"id\":\"ABCD1234\",\"fecha\":\"2000-01-01T00:00:00-05:00\",\"sistema\":\"laravel\","
                        + "\"origen\":\"UsuariosModel::consultar_usuarios\",\"mensaje\":\"fallo laravel\"}\n"
                        + "linea dañada\n",
                StandardCharsets.UTF_8);

        LogErroresController controller = new LogErroresController();

        assertEquals("logErrores", controller.verErrores());

        Map<String, Object> cuerpo = controller.consultarErrores().getBody();
        List<?> errores = (List<?>) cuerpo.get("errores");
        assertEquals(true, cuerpo.get("success"));
        assertEquals(3, errores.size());
        assertTrue(errores.stream().anyMatch(e -> "ABCD1234".equals(((Map<?, ?>) e).get("id"))));
        assertTrue(errores.stream().anyMatch(e -> "java".equals(((Map<?, ?>) e).get("sistema"))));
    }
}
