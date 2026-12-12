package qrdi.java.controllers;

import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;

import org.springframework.http.ResponseEntity;
import org.springframework.stereotype.Controller;
import org.springframework.web.bind.annotation.GetMapping;

import qrdi.java.errores.RegistroErrores;

// Vista técnica para desarrolladores con los errores registrados por Java y Laravel.
// No está enlazada desde el menú. Por ahora no tiene control de roles ni middleware.
//
// GET /logerrores      -> plantilla logErrores.html (la carga logErrores.js)
// GET /logerrores/api  -> JSON con los errores; logErrores.js filtra, ordena y pagina
//                         en el navegador y vuelve a consultar para actualizar en vivo.
@Controller
public class LogErroresController {

    static final int MAX_RESULTADOS = 1000;

    @GetMapping("/logerrores")
    public String verErrores() {
        return "logErrores";
    }

    @GetMapping("/logerrores/api")
    public ResponseEntity<Map<String, Object>> consultarErrores() {

        List<Map<String, Object>> errores = RegistroErrores.leer();

        Map<String, Object> respuesta = new LinkedHashMap<>();
        respuesta.put("success", true);
        respuesta.put("total", errores.size());
        respuesta.put("errores", errores.stream().limit(MAX_RESULTADOS).toList());
        respuesta.put("archivos", List.of(
                RegistroErrores.archivoJava().toString(),
                RegistroErrores.archivoLaravel().toString()));

        return ResponseEntity.ok()
                .header("Cache-Control", "no-store")
                .body(respuesta);
    }
}
