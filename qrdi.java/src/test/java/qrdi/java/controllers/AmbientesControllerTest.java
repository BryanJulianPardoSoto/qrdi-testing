package qrdi.java.controllers;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.mockito.ArgumentMatchers.anyString;
import static org.mockito.Mockito.mock;
import static org.mockito.Mockito.mockStatic;
import static org.mockito.Mockito.when;

import java.sql.Connection;
import java.sql.DriverManager;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.List;
import java.util.Map;

import org.junit.jupiter.api.Test;
import org.mockito.MockedStatic;
import org.springframework.http.HttpStatus;
import org.springframework.mock.web.MockHttpSession;
import org.springframework.test.util.ReflectionTestUtils;

class AmbientesControllerTest {

    @Test
    void devuelveInventarioDelAmbiente() throws Exception {
        var respuesta = consultarConInventario(true);

        assertEquals(HttpStatus.OK, respuesta.getStatusCode());
        assertEquals(Map.of("id", 7, "nombre", "Silla", "cantidad", 25, "estado", "Buen estado"),
                ((List<?>) ((Map<?, ?>) respuesta.getBody().get("data")).get("inventario")).get(0));
    }

    @Test
    void permiteAmbienteSinInventario() throws Exception {
        var respuesta = consultarConInventario(false);

        assertEquals(HttpStatus.OK, respuesta.getStatusCode());
        assertEquals(List.of(), ((Map<?, ?>) respuesta.getBody().get("data")).get("inventario"));
    }

    private org.springframework.http.ResponseEntity<Map<String, Object>> consultarConInventario(boolean conProductos)
            throws Exception {
        Connection conexion = mock(Connection.class);
        PreparedStatement asignaciones = mock(PreparedStatement.class);
        PreparedStatement ambiente = mock(PreparedStatement.class);
        PreparedStatement inventario = mock(PreparedStatement.class);
        ResultSet filasAsignaciones = mock(ResultSet.class);
        ResultSet filasAmbiente = mock(ResultSet.class);
        ResultSet filasInventario = mock(ResultSet.class);
        when(conexion.prepareStatement(anyString())).thenReturn(asignaciones, ambiente, inventario);
        when(asignaciones.executeQuery()).thenReturn(filasAsignaciones);
        when(filasAsignaciones.next()).thenReturn(true);
        when(ambiente.executeQuery()).thenReturn(filasAmbiente);
        when(filasAmbiente.next()).thenReturn(true);
        when(filasAmbiente.getInt("Classroom_ID")).thenReturn(1);
        when(inventario.executeQuery()).thenReturn(filasInventario);
        when(filasInventario.next()).thenReturn(conProductos, false);
        when(filasInventario.getInt("Inventory_ID")).thenReturn(7);
        when(filasInventario.getString("Product_Name")).thenReturn("Silla");
        when(filasInventario.getInt("Quantity")).thenReturn(25);
        when(filasInventario.getString("Product_State")).thenReturn("Buen estado");

        AmbientesController controller = new AmbientesController();
        ReflectionTestUtils.setField(controller, "url", "jdbc:prueba");
        ReflectionTestUtils.setField(controller, "usuarioBd", "usuario");
        ReflectionTestUtils.setField(controller, "claveBd", "clave");
        MockHttpSession session = new MockHttpSession();
        session.setAttribute("user_id", 1);

        try (MockedStatic<DriverManager> driver = mockStatic(DriverManager.class)) {
            driver.when(() -> DriverManager.getConnection("jdbc:prueba", "usuario", "clave"))
                    .thenReturn(conexion);
            return controller.consultarQR("qr", session);
        }
    }

    @Test
    void devuelveErrorSiFallaConsultaDeInventario() throws Exception {
        Connection conexion = mock(Connection.class);
        PreparedStatement asignaciones = mock(PreparedStatement.class);
        PreparedStatement ambiente = mock(PreparedStatement.class);
        ResultSet filasAsignaciones = mock(ResultSet.class);
        ResultSet filasAmbiente = mock(ResultSet.class);
        when(conexion.prepareStatement(anyString())).thenReturn(asignaciones, ambiente)
                .thenThrow(new SQLException("error de inventario"));
        when(asignaciones.executeQuery()).thenReturn(filasAsignaciones);
        when(filasAsignaciones.next()).thenReturn(true);
        when(filasAmbiente.next()).thenReturn(true);
        when(filasAmbiente.getInt("Classroom_ID")).thenReturn(1);
        when(ambiente.executeQuery()).thenReturn(filasAmbiente);

        AmbientesController controller = new AmbientesController();
        ReflectionTestUtils.setField(controller, "url", "jdbc:prueba");
        ReflectionTestUtils.setField(controller, "usuarioBd", "usuario");
        ReflectionTestUtils.setField(controller, "claveBd", "clave");
        MockHttpSession session = new MockHttpSession();
        session.setAttribute("user_id", 1);

        try (MockedStatic<DriverManager> driver = mockStatic(DriverManager.class)) {
            driver.when(() -> DriverManager.getConnection("jdbc:prueba", "usuario", "clave"))
                    .thenReturn(conexion);
            var respuesta = controller.consultarQR("qr", session);
            assertEquals(HttpStatus.INTERNAL_SERVER_ERROR, respuesta.getStatusCode());
            assertEquals(false, respuesta.getBody().get("success"));
        }
    }
}
