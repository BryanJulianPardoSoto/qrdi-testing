package qrdi.java.models;

import static org.junit.jupiter.api.Assertions.assertArrayEquals;
import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.junit.jupiter.api.Assertions.assertNull;
import static org.junit.jupiter.api.Assertions.assertThrows;
import static org.junit.jupiter.api.Assertions.assertTrue;
import static org.mockito.ArgumentMatchers.anyString;
import static org.mockito.Mockito.doThrow;
import static org.mockito.Mockito.mock;
import static org.mockito.Mockito.mockStatic;
import static org.mockito.Mockito.never;
import static org.mockito.Mockito.verify;
import static org.mockito.Mockito.when;

import java.sql.CallableStatement;
import java.sql.Connection;
import java.sql.DriverManager;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;

import org.junit.jupiter.api.AfterEach;
import org.junit.jupiter.api.BeforeEach;
import org.junit.jupiter.api.Test;
import org.mockito.MockedStatic;

// Nivel 1 de la Guía de Pruebas: pruebas del modelo InventarioModel con JUnit 5.
//
// InventarioModel trabaja con JDBC (procedimientos INVENTORY_*). Para no depender de MySQL,
// DriverManager se reemplaza por un simulacro (Mockito) que entrega una conexión falsa:
// así cada prueba controla qué filas "devuelve" la base de datos o qué error lanza.
//
// Cómo reporta errores este modelo (sección 3.4 de la guía): lanza SQLException.
// SQLSTATE 45000 = error de negocio del procedimiento (inventario inexistente o eliminado).

class InventarioModelTest {

    private static final String URL = "jdbc:prueba";
    private static final String USUARIO = "usuario";
    private static final String CLAVE = "clave";

    private InventarioModel modelo;
    private MockedStatic<DriverManager> driver;
    private Connection conexion;
    private CallableStatement procedimiento;
    private PreparedStatement consultaSql;
    private ResultSet filas;

    // Preparar: un modelo nuevo y una base de datos simulada nueva antes de cada prueba,
    // así ninguna prueba depende de otra.

    @BeforeEach
    void preparar() throws SQLException {

        modelo = new InventarioModel();
        modelo.configurarConexion(URL, USUARIO, CLAVE);

        conexion = mock(Connection.class);
        procedimiento = mock(CallableStatement.class);
        consultaSql = mock(PreparedStatement.class);
        filas = mock(ResultSet.class);

        when(conexion.prepareCall(anyString())).thenReturn(procedimiento);
        when(conexion.prepareStatement(anyString())).thenReturn(consultaSql);
        when(procedimiento.executeQuery()).thenReturn(filas);
        when(consultaSql.executeQuery()).thenReturn(filas);

        driver = mockStatic(DriverManager.class);
        driver.when(() -> DriverManager.getConnection(URL, USUARIO, CLAVE)).thenReturn(conexion);
    }

    @AfterEach
    void cerrar() {

        driver.close();
    }

    // Simula una fila de los procedimientos INVENTORY_CONSULTAR*.

    private void unaFilaDeInventario() throws SQLException {

        when(filas.next()).thenReturn(true, false);
        when(filas.getLong("Inventory_ID")).thenReturn(7L);
        when(filas.getInt("User_ID")).thenReturn(1);
        when(filas.getString("Created_By_User_Name")).thenReturn("Admin");
        when(filas.getObject("Updated_By_User_ID")).thenReturn(null);
        when(filas.getString("Updated_By_User_Name")).thenReturn(null);
        when(filas.getInt("Classroom_ID")).thenReturn(3);
        when(filas.getLong("Product_ID")).thenReturn(4L);
        when(filas.getString("Product_Name")).thenReturn("Silla");
        when(filas.getString("Product_Type")).thenReturn("Mobiliario");
        when(filas.getInt("Quantity")).thenReturn(25);
        when(filas.getString("Product_Description")).thenReturn("Silla azul");
        when(filas.getString("Product_State")).thenReturn("Buen estado");
        when(filas.getString("Created_At")).thenReturn("2026-11-01 08:00:00");
        when(filas.getString("Updated_At")).thenReturn("2026-11-02 09:00:00");
    }

    private void sinFilas() throws SQLException {

        when(filas.next()).thenReturn(false);
    }

    // Un error de negocio lanzado con SIGNAL SQLSTATE '45000' en el procedimiento.

    private SQLException errorDeNegocio() {

        return new SQLException("El inventario no existe o fue eliminado.", "45000");
    }

    // ===================================================================
    // LEER: consultarInventario (todos)
    // ===================================================================

    @Test
    void consultarInventario_conDatos_devuelveLasFilasCon14Campos() throws SQLException {

        unaFilaDeInventario();

        ArrayList<Object[]> resultado = modelo.consultarInventario();

        assertEquals(1, resultado.size());
        assertArrayEquals(new Object[] {
                7L, 1, "Admin", null, null, 3, 4L, "Silla", "Mobiliario", 25,
                "Silla azul", "Buen estado", "2026-11-01 08:00:00", "2026-11-02 09:00:00"
        }, resultado.get(0));
        verify(conexion).prepareCall("{CALL INVENTORY_CONSULTAR()}");
    }

    @Test
    void consultarInventario_sinDatos_devuelveListaVacia() throws SQLException {

        sinFilas();

        assertTrue(modelo.consultarInventario().isEmpty());
    }

    @Test
    void consultarInventario_baseDeDatosCaida_lanzaSQLException() {

        // La excepción se crea ANTES del when(): su constructor usa DriverManager, que está simulado.
        SQLException caida = new SQLException("Communications link failure", "08S01");
        driver.when(() -> DriverManager.getConnection(URL, USUARIO, CLAVE)).thenThrow(caida);

        SQLException error = assertThrows(SQLException.class, () -> modelo.consultarInventario());
        assertEquals("08S01", error.getSQLState());
    }

    @Test
    void consultarInventario_cierraLaConexionAlTerminar() throws SQLException {

        sinFilas();

        modelo.consultarInventario();

        verify(filas).close();
        verify(procedimiento).close();
        verify(conexion).close();
    }

    // ===================================================================
    // LEER: consultarInventarioEspecifico (por ID)
    // ===================================================================

    @Test
    void consultarInventarioEspecifico_existente_devuelveElInventario() throws SQLException {

        unaFilaDeInventario();

        ArrayList<Object[]> resultado = modelo.consultarInventarioEspecifico(7L);

        assertEquals(1, resultado.size());
        assertEquals(7L, resultado.get(0)[0]);
        assertEquals("Silla", resultado.get(0)[7]);
        verify(conexion).prepareCall("{CALL INVENTORY_CONSULTAR_ESPE(?)}");
        verify(procedimiento).setObject(1, 7L);
    }

    @Test
    void consultarInventarioEspecifico_inexistente_devuelveVacio() throws SQLException {

        sinFilas();

        assertTrue(modelo.consultarInventarioEspecifico(99L).isEmpty());
    }

    // ===================================================================
    // LEER: consultarInventarioPorAmbiente
    // ===================================================================

    @Test
    void consultarInventarioPorAmbiente_conProductos_devuelveElInventarioDelAmbiente() throws SQLException {

        unaFilaDeInventario();

        ArrayList<Object[]> resultado = modelo.consultarInventarioPorAmbiente(3);

        assertEquals(1, resultado.size());
        assertEquals(3, resultado.get(0)[5]);
        verify(conexion).prepareCall("{CALL INVENTORY_CONSULTAR_AMBIENTE(?)}");
        verify(procedimiento).setObject(1, 3);
    }

    @Test
    void consultarInventarioPorAmbiente_sinProductos_devuelveVacio() throws SQLException {

        sinFilas();

        assertTrue(modelo.consultarInventarioPorAmbiente(99).isEmpty());
    }

    // ===================================================================
    // LEER: consultarInventarioPorProducto
    // ===================================================================

    @Test
    void consultarInventarioPorProducto_registrado_devuelveLosAmbientes() throws SQLException {

        unaFilaDeInventario();

        ArrayList<Object[]> resultado = modelo.consultarInventarioPorProducto(4L);

        assertEquals(1, resultado.size());
        assertEquals(4L, resultado.get(0)[6]);
        verify(conexion).prepareCall("{CALL INVENTORY_CONSULTAR_PRODUCTO(?)}");
        verify(procedimiento).setObject(1, 4L);
    }

    @Test
    void consultarInventarioPorProducto_sinRegistros_devuelveVacio() throws SQLException {

        sinFilas();

        assertTrue(modelo.consultarInventarioPorProducto(99L).isEmpty());
    }

    // ===================================================================
    // LEER: consultarAmbientes
    // ===================================================================

    @Test
    void consultarAmbientes_conDatos_devuelveIdYNumero() throws SQLException {

        when(filas.next()).thenReturn(true, true, false);
        when(filas.getInt("Classroom_ID")).thenReturn(1, 2);
        when(filas.getInt("Classroom_Number")).thenReturn(101, 202);

        ArrayList<Object[]> resultado = modelo.consultarAmbientes();

        assertEquals(2, resultado.size());
        assertArrayEquals(new Object[] {1, 101}, resultado.get(0));
        assertArrayEquals(new Object[] {2, 202}, resultado.get(1));
    }

    @Test
    void consultarAmbientes_sinDatos_devuelveListaVacia() throws SQLException {

        sinFilas();

        assertTrue(modelo.consultarAmbientes().isEmpty());
    }

    @Test
    void consultarAmbientes_errorSql_lanzaSQLException() throws SQLException {

        SQLException tablaInexistente = new SQLException("Table 'CLASSROOMS' doesn't exist", "42S02");
        when(consultaSql.executeQuery()).thenThrow(tablaInexistente);

        assertThrows(SQLException.class, () -> modelo.consultarAmbientes());
    }

    // ===================================================================
    // ACTUALIZAR: modificarInventario
    // ===================================================================

    @Test
    void modificarInventario_existente_enviaLosDatosAlProcedimiento() throws SQLException {

        modelo.modificarInventario(7L, 1, 30, "Silla roja", "Mal estado");

        verify(conexion).prepareCall("{CALL INVENTORY_ACTUALIZAR(?,?,?,?,?)}");
        verify(procedimiento).setObject(1, 7L);
        verify(procedimiento).setObject(2, 1);
        verify(procedimiento).setObject(3, 30);
        verify(procedimiento).setObject(4, "Silla roja");
        verify(procedimiento).setObject(5, "Mal estado");
        verify(procedimiento).executeUpdate();
    }

    @Test
    void modificarInventario_descripcionEnBlanco_seGuardaComoNull() throws SQLException {

        modelo.modificarInventario(7L, 1, 30, "   ", "Buen estado");

        verify(procedimiento).setObject(4, null);
        verify(procedimiento, never()).setObject(4, "   ");
    }

    @Test
    void modificarInventario_inexistente_lanzaErrorDeNegocio45000() throws SQLException {

        SQLException negocio = errorDeNegocio();
        when(procedimiento.executeUpdate()).thenThrow(negocio);

        SQLException error = assertThrows(SQLException.class,
                () -> modelo.modificarInventario(99L, 1, 30, "X", "Buen estado"));
        assertEquals("45000", error.getSQLState());
    }

    // ===================================================================
    // ELIMINAR: eliminarInventario (desactivación lógica)
    // ===================================================================

    @Test
    void eliminarInventario_existente_ejecutaElProcedimiento() throws SQLException {

        modelo.eliminarInventario(7L, 1);

        verify(conexion).prepareCall("{CALL INVENTORY_ELIMINAR(?,?)}");
        verify(procedimiento).setObject(1, 7L);
        verify(procedimiento).setObject(2, 1);
        verify(procedimiento).executeUpdate();
        verify(conexion).close();
    }

    @Test
    void eliminarInventario_inexistente_lanzaErrorDeNegocio45000() throws SQLException {

        SQLException negocio = errorDeNegocio();
        doThrow(negocio).when(procedimiento).executeUpdate();

        SQLException error = assertThrows(SQLException.class, () -> modelo.eliminarInventario(99L, 1));
        assertEquals("45000", error.getSQLState());
    }

    // ===================================================================
    // APOYO: textoONull
    // ===================================================================

    @Test
    void textoONull_conTexto_devuelveElMismoTexto() {

        assertEquals("Silla azul", modelo.textoONull("Silla azul"));
    }

    @Test
    void textoONull_vacioOEnBlancoONull_devuelveNull() {

        assertNull(modelo.textoONull(""));
        assertNull(modelo.textoONull("   "));
        assertNull(modelo.textoONull(null));
    }
}
