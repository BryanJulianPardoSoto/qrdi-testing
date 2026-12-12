package qrdi.java.models;
import java.sql.Connection;
import java.sql.DriverManager;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.sql.Statement;
import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.Set;

// Selección de tablas permitidas a consultar:

public class ConsultaTablasModel {

    private static final List<String> TABLAS_PERMITIDAS = List.of(
            "ROLES",
            "USERS",
            "CLASSROOMS",
            "PRODUCTS",
            "INVENTORIES",
            "SUPPORT");

    private static final Set<String> COLUMNAS_PRIVADAS = Set.of(
            "User_Password",
            "Recover_Code",
            "Authorization_Token");

    private String url;
    private String usuarioBd;
    private String claveBd;

    // Asignación de parametros desde controlador(Inyección de dependencias.)

    public void configurarConexion(String url, String usuarioBd, String claveBd) {

        this.url = url;
        this.usuarioBd = usuarioBd;
        this.claveBd = claveBd;
    }

    // Conexión a base de datos.

    private Connection conectar() throws SQLException {

        return DriverManager.getConnection(url, usuarioBd, claveBd);
    }

    // Retorna el resultado del metodo consultarTablasDisponibles()

    public List<String> consultarTablasDisponibles() throws SQLException {

        try (Connection conexion = conectar()) {

            return consultarTablasDisponibles(conexion);

        }
    }

    private List<String> consultarTablasDisponibles(Connection conexion) throws SQLException {

        List<String> tablasEncontradas = new ArrayList<>();

        try (Statement sentencia = conexion.createStatement();

                ResultSet resultado = sentencia.executeQuery("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")) {

            while (resultado.next()) {

                tablasEncontradas.add(resultado.getString(1));
            }
        }

        // Filtrado entre tablas devueltas desde la base de datos y las permitidas

        List<String> tablasDisponibles = new ArrayList<>();

        // Ciclo anidados: 

        for (String tabla : TABLAS_PERMITIDAS) {

            // Primer ciclo: USUARIOS

            for (String tablaEncontrada : tablasEncontradas) {

                // Primer ciclo : ROLES
                // Segundo ciclo : CLASSROOMS

                if (tabla.equalsIgnoreCase(tablaEncontrada)) {

                    // Tercer ciclo : USURIOS
                    // Se agrega la tabla a la lista y se detiene el segundo ciclo.

                    tablasDisponibles.add(tabla);
                    break;
                }
            }
        }

        return tablasDisponibles;
    }

    public List<String> consultarColumnasDinamica(String tabla) throws SQLException {

        // Validación de tabla vacia.

        if (!TABLAS_PERMITIDAS.contains(tabla)) {

            return null;
        }

        ArrayList<String> columnas = new ArrayList<>();

        try (Connection conexion = conectar()) {

            // Comparación en tabla ingresada y permitidas.

            if (!consultarTablasDisponibles(conexion).contains(tabla)) {

                return null;

            }

            try (Statement sentencia = conexion.createStatement();

                    ResultSet resultadoColumnas = sentencia.executeQuery("SHOW COLUMNS FROM `" + tabla + "`")) {

                while (resultadoColumnas.next()) {

                    String columna = resultadoColumnas.getString("Field");

                    // Validación para solo agregar las columnas permitidas:

                    if (!COLUMNAS_PRIVADAS.contains(columna)) {

                        columnas.add(columna);
                    }

                }
            }
        }

        return columnas;

    }

    // Consulta final de tabla.
    // La columna y el valor son opcionales:
    //   - sin valor              -> toda la tabla (sin WHERE)
    //   - con columna y valor    -> busca el valor solo en esa columna
    //   - con valor, sin columna -> busca el valor en cualquiera de las columnas permitidas (OR)

    public List<Map<String, String>> consultarValores(String nombreTabla, String nombreColumna, String valorColumna)
            throws SQLException {

        List<String> columnas = consultarColumnasDinamica(nombreTabla);

        if (columnas == null) {

            throw new IllegalArgumentException("La tabla no existe.");

        }

        boolean conColumna = nombreColumna != null && !nombreColumna.isBlank();
        boolean conValor = valorColumna != null && !valorColumna.isBlank();

        // La columna, si se envía, debe ser una de las permitidas (evita inyectar nombres de columnas).
        if (conColumna && !columnas.contains(nombreColumna)) {

            throw new IllegalArgumentException("La columna no existe en la tabla.");

        }

        List<String> nombresColumnas = new ArrayList<>();

        // Estructurar las tablas para la consulta dinamica:

        for (String columna : columnas) {

            nombresColumnas.add("`" + columna.replace("`", "``") + "`");

        }

        // Columnas en las que se busca el valor (ninguna si no hay valor).
        
        List<String> columnasFiltro = !conValor ? List.of()

                : conColumna ? List.of(nombreColumna)
                : columnas;

        // Una condición LIKE por columna, unidas con OR. Ej.: CAST(`User_Name` AS CHAR) LIKE ?

        List<String> condiciones = new ArrayList<>();

        for (String columna : columnasFiltro) {

            condiciones.add("CAST(`" + columna.replace("`", "``") + "` AS CHAR) LIKE ?");
        }

        // Consulta dinamica.
        // SELECT + USER_ID,USER_NAME + FROM + USERS [+ WHERE condiciones]
        // Sin LIMIT: devuelve todas las filas que cumplan el criterio (o toda la tabla).

        String sql = "SELECT " + String.join(", ", nombresColumnas)
                + " FROM `" + nombreTabla + "`"
                + (condiciones.isEmpty() ? "" : " WHERE " + String.join(" OR ", condiciones));

        List<Map<String, String>> resultado = new ArrayList<>();

        try (
            
            Connection conexion = conectar();
            PreparedStatement sentencia = conexion.prepareStatement(sql)) {

            // Cada "?" recibe el mismo valor a buscar.

            for (int i = 1; i <= condiciones.size(); i++) {

                sentencia.setString(i, "%" + valorColumna.trim() + "%");
            }

            try (
                
                ResultSet resultadoConsulta = sentencia.executeQuery()
            
            ) {

                while (resultadoConsulta.next()) {
                    
                    Map<String, String> fila = new LinkedHashMap<>();

                    for (String columna : columnas) {

                        fila.put(columna, resultadoConsulta.getString(columna));
                    }
                    resultado.add(fila);
                }
            }
        }

        return resultado;

    }
}