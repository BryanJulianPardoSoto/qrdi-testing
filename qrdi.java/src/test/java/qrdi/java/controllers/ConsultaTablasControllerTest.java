package qrdi.java.controllers;

import static org.junit.jupiter.api.Assertions.assertEquals;

import java.util.Map;

import org.junit.jupiter.api.Test;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.mock.web.MockHttpServletRequest;
import org.springframework.mock.web.MockHttpSession;
import org.springframework.ui.ExtendedModelMap;
import org.springframework.ui.Model;

class ConsultaTablasControllerTest {

    private final ConsultaTablasController controller = new ConsultaTablasController();

    @Test
    void vistaDeConsultaGeneraEnlacesAlHostActualDelProyectoPhp() {
        MockHttpSession session = new MockHttpSession();
        session.setAttribute("user_id", 1);
        session.setAttribute("user_role", 1);
        MockHttpServletRequest request = new MockHttpServletRequest();
        request.setServerName("localhost");
        Model model = new ExtendedModelMap();

        String vista = controller.consultarTablas(session, request, model);

        assertEquals("consultaTablasGeneral", vista);
        assertEquals("http://localhost:8000", model.getAttribute("phpBaseUrl"));
    }

    @Test
    void consultaSinSesionDevuelveNoAutorizado() {

        ResponseEntity<Map<String, Object>> respuesta = controller.consultarValores(
                null, null, null, new MockHttpSession());

        assertEquals(HttpStatus.UNAUTHORIZED, respuesta.getStatusCode());

    }

    @Test
    void consultaDeRolSinPermisoDevuelveProhibido() {

        MockHttpSession session = new MockHttpSession();
        session.setAttribute("user_id", 2);
        session.setAttribute("user_role", 5);

        ResponseEntity<Map<String, Object>> respuesta = controller.consultarValores(
                null, null, null, session);

        assertEquals(HttpStatus.FORBIDDEN, respuesta.getStatusCode());

    }

    @Test
    void consultaSinParametrosDevuelveErrorDeValidacion() {

        MockHttpSession session = new MockHttpSession();
        session.setAttribute("user_id", 1);
        session.setAttribute("user_role", 1);

        ResponseEntity<Map<String, Object>> respuesta = controller.consultarValores(
                null, null, null, session);

        assertEquals(HttpStatus.UNPROCESSABLE_ENTITY, respuesta.getStatusCode());

    }

    @Test
    void tablaNoPermitidaDevuelveNoEncontrado() {

        MockHttpSession session = new MockHttpSession();
        session.setAttribute("user_id", 1);
        session.setAttribute("user_role", 1);

        ResponseEntity<Map<String, Object>> respuesta = controller.consultarColumnas(
                "TABLA_QUE_NO_EXISTE", session);

        assertEquals(HttpStatus.NOT_FOUND, respuesta.getStatusCode());

    }
}
