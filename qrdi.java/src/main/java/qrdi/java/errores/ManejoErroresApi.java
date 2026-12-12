package qrdi.java.errores;

import java.util.Map;

import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.web.bind.MissingServletRequestParameterException;
import org.springframework.web.bind.annotation.ExceptionHandler;
import org.springframework.web.bind.annotation.RestControllerAdvice;
import org.springframework.web.method.annotation.MethodArgumentTypeMismatchException;

// Respuesta uniforme cuando el navegador envía datos mal formados, por ejemplo un ID con letras
// o un campo obligatorio que no llegó. Así el JS recibe { success: false, message } en vez de la
// respuesta por defecto de Spring. Solo aplica a los controladores de este proyecto.

@RestControllerAdvice(basePackages = "qrdi.java.controllers")
public class ManejoErroresApi {

    // Un valor de tipo incorrecto (por ejemplo "abc" en un campo numérico).
    @ExceptionHandler(MethodArgumentTypeMismatchException.class)
    public ResponseEntity<Map<String, Object>> valorNoValido() {

        return respuesta("El valor enviado no es válido. Verifique la información e intente nuevamente.");
    }

    // Un parámetro obligatorio que no llegó a la petición.
    @ExceptionHandler(MissingServletRequestParameterException.class)
    public ResponseEntity<Map<String, Object>> datoFaltante() {

        return respuesta("Falta un dato obligatorio. Verifique la información e intente nuevamente.");
    }

    private ResponseEntity<Map<String, Object>> respuesta(String mensaje) {

        return ResponseEntity.status(HttpStatus.UNPROCESSABLE_CONTENT).body(Map.of(
                "success", false,
                "message", mensaje));
    }
}
