package qrdi.java.models;

import java.sql.Connection;
import java.sql.DriverManager;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.sql.Statement;
import java.util.ArrayList;


import org.springframework.security.crypto.bcrypt.BCryptPasswordEncoder;


public class LoginModel {

    // Atributos Privados

    private String correo;
    private String contrasena;
    private String url;
    private String usuarioBd;
    private String claveBd;

    // BCrypt cost 12: verifica los hashes $2y$ que genera Laravel con Hash::make()

    private final BCryptPasswordEncoder passwordEncoder = new BCryptPasswordEncoder(12);

    // "Constructor" para asignación de correo y contraseña del usuario.

    public void inicializarLogin(String correo, String contrasena) {

        this.correo = correo;
        this.contrasena = contrasena;

    }

    // Creación de conexión a la base de datos.

    public void configurarConexion(String url, String usuarioBd, String claveBd) {

        this.url = url;
        this.usuarioBd = usuarioBd;
        this.claveBd = claveBd;

    }

    // Abre una conexión nueva a la base de datos.

    private Connection conectar() throws SQLException {

        return DriverManager.getConnection(url, usuarioBd, claveBd);

    }

    // Los errores de base de datos se lanzan como SQLException para que el controlador los
    // registre en /logerrores; al usuario solo le llegan los mensajes de validación (String).

    public Object iniciarSesion() throws SQLException {

        try (Connection conexion = conectar()) {

            // Validación inicial: si la tabla de usuarios está vacía, se crea un usuario predeterminado.

            if (tablaUsuariosVacia(conexion)) {

                crearUsuarioPredeterminado(conexion);

                return null; 
            }
            
            // En caso de que la tabla no esté vacía, se procede a validar las credenciales.

            return validarCredenciales(conexion);
        }
    }

    private Object validarCredenciales(Connection conexion) throws SQLException {

        PreparedStatement buscar = conexion.prepareStatement( // Consulta para obtener el usuario por correo electrónico.

                "CALL VALIDACION_USUARIOS(?)");

        buscar.setString(1, correo);

        // Se crea variable con la cantidad de registros obtenidos

        ResultSet datos = buscar.executeQuery();

        if (!datos.next()) { // Si no se obtiene ningún registro, el correo no existe en la base de datos.

            buscar.close();
            return "Contraseña o Correo incorrectos";
        }
        
        // Se obtiene el ID del usuario, la contraseña encriptada y el estado de la cuenta desde base de datos.

        int userId = datos.getInt("User_ID");
        String passwordHash = datos.getString("User_Password");
        boolean activo = datos.getBoolean("User_Estate");

        buscar.close();

        // Verificación de contraseña ingresada y obtenida desde base de datos.

        if (!verificarContrasena(contrasena, passwordHash)) {

            return "Contraseña o Correo incorrectos";
        }
        if (!activo) {

            return "Su cuenta se encuentra inactiva. Contacte al administrador.";
        }

        ArrayList<Rol> roles = consultarRoles(conexion, userId);

        if (roles.isEmpty()) {

            return "El usuario no tiene roles asignados. Contacte al administrador.";

        }

        ArrayList<Object> resultado = new ArrayList<>();

        resultado.add(userId);
        resultado.add(roles);

        // Se agrega la lista de roles al resultado. [userId, roles]

        return resultado;
    }

    // Método para seleccionar un rol específico de un usuario. Retorna el rol si existe, de lo contrario un mensaje de error.
    // Se muestra cuando el inicio es exitoso y se requiere seleccionar un rol específico.(lista des)

    public Object seleccionarRol(int userId, int rolId) throws SQLException {

        try (Connection conexion = conectar();
                PreparedStatement sentencia = conexion.prepareStatement("CALL SELECCION_ROL(?, ?)")) {

            sentencia.setInt(1, userId);
            sentencia.setInt(2, rolId);

            try (ResultSet datos = sentencia.executeQuery()) {

                if (datos.next()) {

                    return new Rol(datos.getInt("Rol_ID"), datos.getString("Rol_name"));
                }
            }

            return "El rol seleccionado no está asignado a este usuario.";
        }
    }

    // Método privado para consultar los roles de un usuario. Retorna una lista de roles.

    private ArrayList<Rol> consultarRoles(Connection conexion, int userId) throws SQLException {

        ArrayList<Rol> roles = new ArrayList<>();

        PreparedStatement sentencia = conexion.prepareStatement(

                "CALL CONSULTAR_ROL(?)");

        sentencia.setInt(1, userId);
        ResultSet datos = sentencia.executeQuery();
        while (datos.next()) {
            roles.add(new Rol(datos.getInt("Rol_ID"), datos.getString("Rol_name")));
        }
        sentencia.close();
        return roles;
    }

    private boolean verificarContrasena(String contrasena, String hashAlmacenado) {

        if (hashAlmacenado == null) {

            return false;
        }
        try {

            return passwordEncoder.matches(contrasena == null ? "" : contrasena, hashAlmacenado);


        } catch (IllegalArgumentException e) {
            
            return false;
        }
    }


    private boolean tablaUsuariosVacia(Connection conexion) throws SQLException {

        PreparedStatement contar = conexion.prepareStatement("CALL REVISION_USUARIOS");
        ResultSet total = contar.executeQuery();
        
        total.next();

        int cantidad = total.getInt(1);
        contar.close();

        // Expresion booleana para retornar si la tabla es vacia.

        return cantidad == 0;
    }

    private void crearUsuarioPredeterminado(Connection conexion) throws SQLException {

        // 1. Insertar el usuario y pedir el ID generado

        PreparedStatement insertar = conexion.prepareStatement(

                "CALL AGREGAR_ADMIN(?, ?)", Statement.RETURN_GENERATED_KEYS);

        insertar.setString(1, passwordEncoder.encode("@Bryan2076")); // Encriptación de la contraseña predeterminada
        insertar.setInt(2, 1); // User_Estate = activo
        insertar.executeUpdate();

        insertar.close();
    }
}
