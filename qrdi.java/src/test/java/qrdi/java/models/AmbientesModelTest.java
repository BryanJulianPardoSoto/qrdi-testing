package qrdi.java.models;

import static org.junit.jupiter.api.Assertions.assertArrayEquals;
import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.mockito.Mockito.mock;
import static org.mockito.Mockito.mockStatic;
import static org.mockito.Mockito.verify;
import static org.mockito.Mockito.when;

import java.sql.Connection;
import java.sql.DriverManager;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.util.ArrayList;

import org.junit.jupiter.api.Test;
import org.mockito.MockedStatic;

class AmbientesModelTest {

    @Test
    void consultaInventarioActivoDelAmbienteConEstadoDelProducto() throws Exception {
        Connection conexion = mock(Connection.class);
        PreparedStatement sentencia = mock(PreparedStatement.class);
        ResultSet filas = mock(ResultSet.class);
        String sql = "CALL AMBIENTE_CONSULTAR_INVENTARIO(?)";
        when(conexion.prepareStatement(sql)).thenReturn(sentencia);
        when(sentencia.executeQuery()).thenReturn(filas);
        when(filas.next()).thenReturn(true, false);
        when(filas.getInt("Inventory_ID")).thenReturn(1);
        when(filas.getString("Product_Name")).thenReturn("Silla");
        when(filas.getInt("Quantity")).thenReturn(25);
        when(filas.getString("Product_State")).thenReturn("Buen estado");

        AmbientesModel modelo = new AmbientesModel();
        modelo.configurarConexion("jdbc:prueba", "usuario", "clave");
        try (MockedStatic<DriverManager> driver = mockStatic(DriverManager.class)) {
            driver.when(() -> DriverManager.getConnection("jdbc:prueba", "usuario", "clave"))
                    .thenReturn(conexion);
            ArrayList<Object> inventario = modelo.obtenerInventarioAmbiente(1);
            assertEquals(1, inventario.size());
            assertArrayEquals(new Object[] {1, "Silla", 25, "Buen estado"}, (Object[]) inventario.get(0));
            verify(sentencia).setInt(1, 1);
        }
    }
}
