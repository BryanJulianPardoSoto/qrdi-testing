package qrdi.java.models;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.junit.jupiter.api.Assertions.assertFalse;
import static org.junit.jupiter.api.Assertions.assertNull;
import static org.junit.jupiter.api.Assertions.assertTrue;
import static org.mockito.Mockito.mock;
import static org.mockito.Mockito.mockStatic;
import static org.mockito.Mockito.verify;
import static org.mockito.Mockito.when;

import java.sql.CallableStatement;
import java.sql.Connection;
import java.sql.DriverManager;
import java.sql.ResultSet;

import org.junit.jupiter.api.Test;
import org.mockito.MockedStatic;

// Prueba que AsignarAmbienteModel llame a cada procedimiento con los parámetros correctos
// y que interprete bien la columna 'resultado'.
class AsignarAmbienteModelTest {

    private final Connection conexion = mock(Connection.class);
    private final CallableStatement sentencia = mock(CallableStatement.class);
    private final ResultSet filas = mock(ResultSet.class);

    private AsignarAmbienteModel nuevoModelo() {
        AsignarAmbienteModel modelo = new AsignarAmbienteModel();
        modelo.configurarConexion("jdbc:prueba", "usuario", "clave");
        return modelo;
    }

    private MockedStatic<DriverManager> conexionSimulada() {
        MockedStatic<DriverManager> driver = mockStatic(DriverManager.class);
        driver.when(() -> DriverManager.getConnection("jdbc:prueba", "usuario", "clave")).thenReturn(conexion);
        return driver;
    }

    @Test
    void registraAsignacionConElCodigoQr() throws Exception {
        when(conexion.prepareCall("{CALL ASIGNACION_REGISTRAR(?,?)}")).thenReturn(sentencia);
        when(sentencia.executeQuery()).thenReturn(filas);
        when(filas.next()).thenReturn(true);
        when(filas.getString("resultado")).thenReturn("asignado");

        try (MockedStatic<DriverManager> driver = conexionSimulada()) {
            assertEquals("asignado", nuevoModelo().registrarAsignacion(3, "qr-123"));
            verify(sentencia).setInt(1, 3);
            verify(sentencia).setString(2, "qr-123");
        }
    }

    @Test
    void devuelveElMotivoCuandoNoSePuedeAsignar() throws Exception {
        when(conexion.prepareCall("{CALL ASIGNACION_REGISTRAR(?,?)}")).thenReturn(sentencia);
        when(sentencia.executeQuery()).thenReturn(filas);
        when(filas.next()).thenReturn(true);
        when(filas.getString("resultado")).thenReturn("ambiente_ocupado");

        try (MockedStatic<DriverManager> driver = conexionSimulada()) {
            assertEquals("ambiente_ocupado", nuevoModelo().registrarAsignacion(3, "qr-123"));
        }
    }

    @Test
    void devuelveNullSiElInstructorNoTieneAmbiente() throws Exception {
        when(conexion.prepareCall("{CALL ASIGNACION_CONSULTAR_ACTIVA(?)}")).thenReturn(sentencia);
        when(sentencia.executeQuery()).thenReturn(filas);
        when(filas.next()).thenReturn(false);

        try (MockedStatic<DriverManager> driver = conexionSimulada()) {
            assertNull(nuevoModelo().consultarAsignacionActiva(3));
        }
    }

    @Test
    void terminaAsignacionYGuardaObservacionVaciaComoNull() throws Exception {
        when(conexion.prepareCall("{CALL ASIGNACION_TERMINAR(?,?)}")).thenReturn(sentencia);
        when(sentencia.executeQuery()).thenReturn(filas);
        when(filas.next()).thenReturn(true);
        when(filas.getInt("resultado")).thenReturn(1);

        try (MockedStatic<DriverManager> driver = conexionSimulada()) {
            assertTrue(nuevoModelo().terminarAsignacion(3, "   "));
            verify(sentencia).setInt(1, 3);
            verify(sentencia).setString(2, null);
        }
    }

    @Test
    void noAceptaEntregaQueNoEstaPendiente() throws Exception {
        when(conexion.prepareCall("{CALL ASIGNACION_ACEPTAR_ENTREGA(?,?)}")).thenReturn(sentencia);
        when(sentencia.executeQuery()).thenReturn(filas);
        when(filas.next()).thenReturn(true);
        when(filas.getInt("resultado")).thenReturn(0);

        try (MockedStatic<DriverManager> driver = conexionSimulada()) {
            assertFalse(nuevoModelo().aceptarEntrega(10, 4));
            verify(sentencia).setInt(1, 10);
            verify(sentencia).setInt(2, 4);
        }
    }
}
