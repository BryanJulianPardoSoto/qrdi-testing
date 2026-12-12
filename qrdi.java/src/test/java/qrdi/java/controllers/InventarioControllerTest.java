package qrdi.java.controllers;

import static org.hamcrest.Matchers.hasSize;
import static org.hamcrest.Matchers.startsWith;
import static org.mockito.ArgumentMatchers.anyString;
import static org.mockito.Mockito.mock;
import static org.mockito.Mockito.mockStatic;
import static org.mockito.Mockito.never;
import static org.mockito.Mockito.verify;
import static org.mockito.Mockito.when;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.get;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.post;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.jsonPath;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.model;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.redirectedUrl;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.status;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.view;
import static org.springframework.test.web.servlet.setup.MockMvcBuilders.standaloneSetup;

import java.nio.file.Path;
import java.sql.CallableStatement;
import java.sql.Connection;
import java.sql.DriverManager;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;

import org.junit.jupiter.api.AfterEach;
import org.junit.jupiter.api.BeforeEach;
import org.junit.jupiter.api.Test;
import org.junit.jupiter.api.io.TempDir;
import org.mockito.MockedStatic;
import org.springframework.mock.web.MockHttpSession;
import org.springframework.test.util.ReflectionTestUtils;
import org.springframework.test.web.servlet.MockMvc;
import org.springframework.web.servlet.view.InternalResourceViewResolver;

import qrdi.java.errores.RegistroErrores;

// Nivel 2 de la Guía de Pruebas: salida HTTP de InventarioController con MockMvc (standaloneSetup).
// Solo se revisa lo que le corresponde al controlador: rutas, códigos HTTP, vista,
// redirección y el JSON que recibe inventario.js. La lógica ya se probó en InventarioModelTest.
//
// El controlador crea el modelo por dentro (new InventarioModel()), así que, como en el nivel 1,
// DriverManager se simula para no necesitar MySQL. La sesión se simula con MockHttpSession:
// rol 1 = administrador.
//
// Nota: el REGISTRO (crear) de inventario no está en Java; lo hace Laravel
// (POST /inventario/registrar en qrdi.php). Por eso aquí no hay prueba de "crear".

class InventarioControllerTest {

    private static final String URL = "jdbc:prueba";

    @TempDir
    Path carpetaLogs;

    private MockMvc mvc;
    private MockHttpSession administrador;
    private MockedStatic<DriverManager> driver;
    private Connection conexion;
    private CallableStatement procedimiento;
    private PreparedStatement consultaSql;
    private ResultSet filas;
    private Object archivoLogOriginal;

    @BeforeEach
    void preparar() throws SQLException {

        InventarioController controlador = new InventarioController();
        ReflectionTestUtils.setField(controlador, "url", URL);
        ReflectionTestUtils.setField(controlador, "usuarioBd", "usuario");
        ReflectionTestUtils.setField(controlador, "claveBd", "clave");

        // ViewResolver simple: evita el error "Circular view path" porque la vista
        // "inventario" se llama igual que la ruta /inventario (sección "Errores frecuentes").
        mvc = standaloneSetup(controlador)
                .setViewResolvers(new InternalResourceViewResolver("/templates/", ".html"))
                .build();

        administrador = new MockHttpSession();
        administrador.setAttribute("user_id", 1);
        administrador.setAttribute("user_role", 1);

        conexion = mock(Connection.class);
        procedimiento = mock(CallableStatement.class);
        consultaSql = mock(PreparedStatement.class);
        filas = mock(ResultSet.class);
        when(conexion.prepareCall(anyString())).thenReturn(procedimiento);
        when(conexion.prepareStatement(anyString())).thenReturn(consultaSql);
        when(procedimiento.executeQuery()).thenReturn(filas);
        when(consultaSql.executeQuery()).thenReturn(filas);

        driver = mockStatic(DriverManager.class);
        driver.when(() -> DriverManager.getConnection(URL, "usuario", "clave")).thenReturn(conexion);

        // Los errores 500 se registran en un archivo temporal y no en logs/errores.log del proyecto.
        archivoLogOriginal = ReflectionTestUtils.getField(RegistroErrores.class, "archivoJava");
        ReflectionTestUtils.setField(RegistroErrores.class, "archivoJava", carpetaLogs.resolve("errores.log"));
    }

    @AfterEach
    void cerrar() {

        driver.close();
        ReflectionTestUtils.setField(RegistroErrores.class, "archivoJava", archivoLogOriginal);
    }

    private MockHttpSession sesionConRol(int rol) {

        MockHttpSession sesion = new MockHttpSession();
        sesion.setAttribute("user_id", 2);
        sesion.setAttribute("user_role", rol);
        return sesion;
    }

    private void unaFilaDeInventario() throws SQLException {

        when(filas.next()).thenReturn(true, false);
        when(filas.getLong("Inventory_ID")).thenReturn(7L);
        when(filas.getInt("Classroom_ID")).thenReturn(3);
        when(filas.getLong("Product_ID")).thenReturn(4L);
        when(filas.getString("Product_Name")).thenReturn("Silla");
        when(filas.getInt("Quantity")).thenReturn(25);
        when(filas.getString("Product_State")).thenReturn("Buen estado");
    }

    // ===================================================================
    // LISTAR: vista GET /inventario
    // ===================================================================

    @Test
    void vista_administrador_responde200_conLaVistaInventario() throws Exception {

        mvc.perform(get("/inventario").session(administrador))
                .andExpect(status().isOk())
                .andExpect(view().name("inventario"))
                .andExpect(model().attribute("phpBaseUrl", startsWith("http://")));
    }

    @Test
    void vista_sinSesion_redirige302AlInicio() throws Exception {

        mvc.perform(get("/inventario"))
                .andExpect(status().is3xxRedirection())
                .andExpect(redirectedUrl("/"));
    }

    // ===================================================================
    // LISTAR: GET /inventario/api/consultar
    // ===================================================================

    @Test
    void listar_responde200_conLosInventarios() throws Exception {

        unaFilaDeInventario();

        mvc.perform(get("/inventario/api/consultar").session(administrador))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$.success").value(true))
                .andExpect(jsonPath("$.inventarios", hasSize(1)))
                .andExpect(jsonPath("$.inventarios[0].inventoryId").value(7))
                .andExpect(jsonPath("$.inventarios[0].productName").value("Silla"));
    }

    @Test
    void listar_sinDatos_responde200_conListaVacia() throws Exception {

        when(filas.next()).thenReturn(false);

        mvc.perform(get("/inventario/api/consultar").session(administrador))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$.inventarios", hasSize(0)));
    }

    @Test
    void listar_sinSesion_responde401() throws Exception {

        mvc.perform(get("/inventario/api/consultar"))
                .andExpect(status().isUnauthorized())
                .andExpect(jsonPath("$.success").value(false));
    }

    @Test
    void listar_usuarioSinPermiso_responde403() throws Exception {

        mvc.perform(get("/inventario/api/consultar").session(sesionConRol(2)))
                .andExpect(status().isForbidden());
    }

    @Test
    void listar_baseDeDatosCaida_responde500_conCodigoDeError() throws Exception {

        // La excepción se crea ANTES del when(): su constructor usa DriverManager, que está simulado.
        SQLException caida = new SQLException("Communications link failure", "08S01");
        driver.when(() -> DriverManager.getConnection(URL, "usuario", "clave")).thenThrow(caida);

        mvc.perform(get("/inventario/api/consultar").session(administrador))
                .andExpect(status().isInternalServerError())
                .andExpect(jsonPath("$.success").value(false))
                .andExpect(jsonPath("$.errorId").exists());
    }

    // ===================================================================
    // LEER: GET /inventario/api/consultar-especifico
    // ===================================================================

    @Test
    void consultarEspecifico_existente_responde200() throws Exception {

        unaFilaDeInventario();

        mvc.perform(get("/inventario/api/consultar-especifico").param("inventoryId", "7").session(administrador))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$.inventarios[0].inventoryId").value(7));
    }

    @Test
    void consultarEspecifico_inexistente_responde404() throws Exception {

        when(filas.next()).thenReturn(false);

        mvc.perform(get("/inventario/api/consultar-especifico").param("inventoryId", "99").session(administrador))
                .andExpect(status().isNotFound());
    }

    @Test
    void consultarEspecifico_idInvalido_responde422() throws Exception {

        mvc.perform(get("/inventario/api/consultar-especifico").param("inventoryId", "0").session(administrador))
                .andExpect(status().isUnprocessableContent());
        mvc.perform(get("/inventario/api/consultar-especifico").session(administrador))
                .andExpect(status().isUnprocessableContent());
    }

    // ===================================================================
    // LEER: GET /inventario/api/consultar-ambiente y /consultar-producto
    // ===================================================================

    @Test
    void consultarPorAmbiente_valido_responde200() throws Exception {

        unaFilaDeInventario();

        mvc.perform(get("/inventario/api/consultar-ambiente").param("ambienteId", "3").session(administrador))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$.inventarios[0].ambienteId").value(3));
    }

    @Test
    void consultarPorAmbiente_ambienteInvalido_responde422() throws Exception {

        mvc.perform(get("/inventario/api/consultar-ambiente").param("ambienteId", "-1").session(administrador))
                .andExpect(status().isUnprocessableContent());
    }

    @Test
    void consultarPorProducto_valido_responde200() throws Exception {

        unaFilaDeInventario();

        mvc.perform(get("/inventario/api/consultar-producto").param("productId", "4").session(administrador))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$.inventarios[0].productId").value(4));
    }

    @Test
    void consultarPorProducto_sinProducto_responde422() throws Exception {

        mvc.perform(get("/inventario/api/consultar-producto").session(administrador))
                .andExpect(status().isUnprocessableContent());
    }

    @Test
    void consultarAmbientes_responde200_conLaLista() throws Exception {

        when(filas.next()).thenReturn(true, false);
        when(filas.getInt("Classroom_ID")).thenReturn(1);
        when(filas.getInt("Classroom_Number")).thenReturn(101);

        mvc.perform(get("/inventario/api/ambientes").session(administrador))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$.ambientes", hasSize(1)))
                .andExpect(jsonPath("$.ambientes[0].numeroAmbiente").value(101));
    }

    // ===================================================================
    // ACTUALIZAR: POST /inventario/api/actualizar
    // ===================================================================

    @Test
    void actualizar_datosValidos_responde200_yLlamaAlProcedimiento() throws Exception {

        mvc.perform(post("/inventario/api/actualizar").session(administrador)
                        .param("inventoryId", "7")
                        .param("quantity", "30")
                        .param("productDescription", "Silla roja")
                        .param("productState", "Mal estado"))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$.success").value(true))
                .andExpect(jsonPath("$.message").value("Inventario modificado exitosamente"));

        verify(conexion).prepareCall("{CALL INVENTORY_ACTUALIZAR(?,?,?,?,?)}");
        verify(procedimiento).setObject(3, 30);
    }

    @Test
    void actualizar_cantidadFueraDeRango_responde422_yNoGuarda() throws Exception {

        mvc.perform(post("/inventario/api/actualizar").session(administrador)
                        .param("inventoryId", "7").param("quantity", "0").param("productState", "Buen estado"))
                .andExpect(status().isUnprocessableContent());
        mvc.perform(post("/inventario/api/actualizar").session(administrador)
                        .param("inventoryId", "7").param("quantity", "51").param("productState", "Buen estado"))
                .andExpect(status().isUnprocessableContent());

        verify(conexion, never()).prepareCall(anyString());
    }

    @Test
    void actualizar_descripcionDemasiadoLarga_responde422() throws Exception {

        mvc.perform(post("/inventario/api/actualizar").session(administrador)
                        .param("inventoryId", "7").param("quantity", "5")
                        .param("productDescription", "x".repeat(1001))
                        .param("productState", "Buen estado"))
                .andExpect(status().isUnprocessableContent());
    }

    @Test
    void actualizar_estadoInvalido_responde422() throws Exception {

        mvc.perform(post("/inventario/api/actualizar").session(administrador)
                        .param("inventoryId", "7").param("quantity", "5").param("productState", "Regular"))
                .andExpect(status().isUnprocessableContent());
    }

    @Test
    void actualizar_inexistente_responde422_conMensajeDelProcedimiento() throws Exception {

        SQLException negocio = new SQLException("El inventario no existe o fue eliminado.", "45000");
        when(procedimiento.executeUpdate()).thenThrow(negocio);

        mvc.perform(post("/inventario/api/actualizar").session(administrador)
                        .param("inventoryId", "99").param("quantity", "5").param("productState", "Buen estado"))
                .andExpect(status().isUnprocessableContent())
                .andExpect(jsonPath("$.message").value("El inventario no existe o fue eliminado."));
    }

    @Test
    void actualizar_sinCantidad_responde400() throws Exception {

        mvc.perform(post("/inventario/api/actualizar").session(administrador)
                        .param("inventoryId", "7").param("productState", "Buen estado"))
                .andExpect(status().isBadRequest());
    }

    @Test
    void actualizar_usuarioSinPermiso_responde403() throws Exception {

        mvc.perform(post("/inventario/api/actualizar").session(sesionConRol(2))
                        .param("inventoryId", "7").param("quantity", "5").param("productState", "Buen estado"))
                .andExpect(status().isForbidden());
    }

    // ===================================================================
    // ELIMINAR: POST /inventario/api/eliminar
    // ===================================================================

    @Test
    void eliminar_existente_responde200_yDesactiva() throws Exception {

        mvc.perform(post("/inventario/api/eliminar").session(administrador).param("inventoryId", "7"))
                .andExpect(status().isOk())
                .andExpect(jsonPath("$.message").value("Inventario desactivado exitosamente"));

        verify(conexion).prepareCall("{CALL INVENTORY_ELIMINAR(?,?)}");
        verify(procedimiento).setObject(1, 7L);
    }

    @Test
    void eliminar_inexistente_responde422() throws Exception {

        SQLException negocio = new SQLException("El inventario no existe o ya fue eliminado.", "45000");
        when(procedimiento.executeUpdate()).thenThrow(negocio);

        mvc.perform(post("/inventario/api/eliminar").session(administrador).param("inventoryId", "99"))
                .andExpect(status().isUnprocessableContent());
    }

    @Test
    void eliminar_errorTecnico_responde500() throws Exception {

        SQLException tecnico = new SQLException("Lock wait timeout exceeded", "40001");
        when(procedimiento.executeUpdate()).thenThrow(tecnico);

        mvc.perform(post("/inventario/api/eliminar").session(administrador).param("inventoryId", "7"))
                .andExpect(status().isInternalServerError())
                .andExpect(jsonPath("$.errorId").exists());
    }

    @Test
    void eliminar_sinSesion_responde401() throws Exception {

        mvc.perform(post("/inventario/api/eliminar").param("inventoryId", "7"))
                .andExpect(status().isUnauthorized());
    }

    @Test
    void eliminar_conGet_responde405() throws Exception {

        mvc.perform(get("/inventario/api/eliminar").session(administrador).param("inventoryId", "7"))
                .andExpect(status().isMethodNotAllowed());
    }
}
