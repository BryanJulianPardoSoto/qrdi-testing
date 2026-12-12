package qrdi.java.models;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.junit.jupiter.api.Assertions.assertNull;
import static org.mockito.Mockito.mock;
import static org.mockito.Mockito.mockStatic;
import static org.mockito.Mockito.verify;
import static org.mockito.Mockito.when;

import java.sql.Connection;
import java.sql.DriverManager;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.Statement;
import java.util.List;
import java.util.Map;

import org.junit.jupiter.api.Test;
import org.mockito.MockedStatic;

class ConsultaTablasModelTest {

    @Test
    void muestraSoloTablasPermitidasQueExisten() throws Exception {
        Connection conexion = mock(Connection.class);
        Statement sentencia = mock(Statement.class);
        ResultSet resultado = mock(ResultSet.class);
        when(conexion.createStatement()).thenReturn(sentencia);
        when(sentencia.executeQuery("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")).thenReturn(resultado);
        when(resultado.next()).thenReturn(true, true, true, false);
        when(resultado.getString(1)).thenReturn("users", "OTRA_TABLA", "ROLES");

        ConsultaTablasModel modelo = new ConsultaTablasModel();
        modelo.configurarConexion("jdbc:prueba", "usuario", "clave");
        try (MockedStatic<DriverManager> driver = mockStatic(DriverManager.class)) {
            driver.when(() -> DriverManager.getConnection("jdbc:prueba", "usuario", "clave"))
                    .thenReturn(conexion);
            assertEquals(List.of("ROLES", "USERS"), modelo.consultarTablasDisponibles());
        }
    }

    @Test
    void muestraColumnasSinContrasenas() throws Exception {
        Connection conexion = mock(Connection.class);
        Statement sentenciaTablas = mock(Statement.class);
        Statement sentenciaColumnas = mock(Statement.class);
        ResultSet tablas = mock(ResultSet.class);
        ResultSet columnas = mock(ResultSet.class);
        when(conexion.createStatement()).thenReturn(sentenciaTablas, sentenciaColumnas);
        when(sentenciaTablas.executeQuery("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")).thenReturn(tablas);
        when(tablas.next()).thenReturn(true, false);
        when(tablas.getString(1)).thenReturn("USERS");
        when(sentenciaColumnas.executeQuery("SHOW COLUMNS FROM `USERS`")).thenReturn(columnas);
        when(columnas.next()).thenReturn(true, true, true, false);
        when(columnas.getString("Field")).thenReturn("User_ID", "User_Password", "User_Name");

        ConsultaTablasModel modelo = new ConsultaTablasModel();
        modelo.configurarConexion("jdbc:prueba", "usuario", "clave");
        try (MockedStatic<DriverManager> driver = mockStatic(DriverManager.class)) {
            driver.when(() -> DriverManager.getConnection("jdbc:prueba", "usuario", "clave"))
                    .thenReturn(conexion);
            assertEquals(List.of("User_ID", "User_Name"), modelo.consultarColumnasDinamica("USERS"));
        }
    }

    @Test
    void rechazaTablaNoPermitidaSinConsultarLaBase() throws Exception {
        assertNull(new ConsultaTablasModel().consultarColumnasDinamica("USERS`"));
    }

    @Test
    void consultaRegistrosConTodasLasColumnasPermitidas() throws Exception {
        Connection conexion = mock(Connection.class);
        Statement sentenciaTablas = mock(Statement.class);
        Statement sentenciaColumnas = mock(Statement.class);
        PreparedStatement consulta = mock(PreparedStatement.class);
        ResultSet tablas = mock(ResultSet.class);
        ResultSet columnas = mock(ResultSet.class);
        ResultSet filas = mock(ResultSet.class);
        when(conexion.createStatement()).thenReturn(sentenciaTablas, sentenciaColumnas);
        when(sentenciaTablas.executeQuery("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")).thenReturn(tablas);
        when(tablas.next()).thenReturn(true, false);
        when(tablas.getString(1)).thenReturn("USERS");
        when(sentenciaColumnas.executeQuery("SHOW COLUMNS FROM `USERS`")).thenReturn(columnas);
        when(columnas.next()).thenReturn(true, true, true, false);
        when(columnas.getString("Field")).thenReturn("User_ID", "User_Name", "User_Password");
        when(conexion.prepareStatement(
                "SELECT `User_ID`, `User_Name` FROM `USERS` WHERE CAST(`User_Name` AS CHAR) LIKE ?"))
                .thenReturn(consulta);
        when(consulta.executeQuery()).thenReturn(filas);
        when(filas.next()).thenReturn(true, true, false);
        when(filas.getString("User_ID")).thenReturn("1", "2");
        when(filas.getString("User_Name")).thenReturn("Ana", "Ana María");

        ConsultaTablasModel modelo = new ConsultaTablasModel();
        modelo.configurarConexion("jdbc:prueba", "usuario", "clave");
        try (MockedStatic<DriverManager> driver = mockStatic(DriverManager.class)) {
            driver.when(() -> DriverManager.getConnection("jdbc:prueba", "usuario", "clave"))
                    .thenReturn(conexion);
            assertEquals(List.of(
                    Map.of("User_ID", "1", "User_Name", "Ana"),
                    Map.of("User_ID", "2", "User_Name", "Ana María")),
                    modelo.consultarValores("USERS", "User_Name", "Ana"));
            verify(consulta).setString(1, "%Ana%");
        }
    }

    // Prepara la base simulada con la tabla USERS y sus columnas User_ID y User_Name,
    // y devuelve una fila al ejecutar la consulta indicada.
    private ResultSet simularUsuarios(Connection conexion, PreparedStatement consulta, String sql) throws Exception {
        Statement sentenciaTablas = mock(Statement.class);
        Statement sentenciaColumnas = mock(Statement.class);
        ResultSet tablas = mock(ResultSet.class);
        ResultSet columnas = mock(ResultSet.class);
        ResultSet filas = mock(ResultSet.class);
        when(conexion.createStatement()).thenReturn(sentenciaTablas, sentenciaColumnas);
        when(sentenciaTablas.executeQuery("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")).thenReturn(tablas);
        when(tablas.next()).thenReturn(true, false);
        when(tablas.getString(1)).thenReturn("USERS");
        when(sentenciaColumnas.executeQuery("SHOW COLUMNS FROM `USERS`")).thenReturn(columnas);
        when(columnas.next()).thenReturn(true, true, false);
        when(columnas.getString("Field")).thenReturn("User_ID", "User_Name");
        when(conexion.prepareStatement(sql)).thenReturn(consulta);
        when(consulta.executeQuery()).thenReturn(filas);
        when(filas.next()).thenReturn(true, false);
        when(filas.getString("User_ID")).thenReturn("1");
        when(filas.getString("User_Name")).thenReturn("Ana");
        return filas;
    }

    @Test
    void consultaTodaLaTablaSinColumnaNiValor() throws Exception {
        Connection conexion = mock(Connection.class);
        PreparedStatement consulta = mock(PreparedStatement.class);
        simularUsuarios(conexion, consulta, "SELECT `User_ID`, `User_Name` FROM `USERS`");

        ConsultaTablasModel modelo = new ConsultaTablasModel();
        modelo.configurarConexion("jdbc:prueba", "usuario", "clave");
        try (MockedStatic<DriverManager> driver = mockStatic(DriverManager.class)) {
            driver.when(() -> DriverManager.getConnection("jdbc:prueba", "usuario", "clave"))
                    .thenReturn(conexion);
            assertEquals(List.of(Map.of("User_ID", "1", "User_Name", "Ana")),
                    modelo.consultarValores("USERS", "", ""));
        }
    }

    @Test
    void buscaElValorEnTodasLasColumnasSiNoHayColumna() throws Exception {
        Connection conexion = mock(Connection.class);
        PreparedStatement consulta = mock(PreparedStatement.class);
        simularUsuarios(conexion, consulta, "SELECT `User_ID`, `User_Name` FROM `USERS` WHERE "
                + "CAST(`User_ID` AS CHAR) LIKE ? OR CAST(`User_Name` AS CHAR) LIKE ?");

        ConsultaTablasModel modelo = new ConsultaTablasModel();
        modelo.configurarConexion("jdbc:prueba", "usuario", "clave");
        try (MockedStatic<DriverManager> driver = mockStatic(DriverManager.class)) {
            driver.when(() -> DriverManager.getConnection("jdbc:prueba", "usuario", "clave"))
                    .thenReturn(conexion);
            assertEquals(List.of(Map.of("User_ID", "1", "User_Name", "Ana")),
                    modelo.consultarValores("USERS", null, "Ana"));
            verify(consulta).setString(1, "%Ana%");
            verify(consulta).setString(2, "%Ana%");
        }
    }
}
