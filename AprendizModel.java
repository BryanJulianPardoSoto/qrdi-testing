package institucion.aprendices.models;

import java.sql.DriverManager;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.CallableStatement;
import java.sql.Connection;
import java.sql.SQLException;
import java.util.ArrayList;

public class AprendizModel {
    
    private String tipoDoc;
    private String documento;
    private String nombres;
    private String apellidos;
    private String nacimiento;
    private String correo;
    private String telefono;
    private String ciudad;
    private String direccion;
    private String formacion;
    
    public void inicializarAprendiz(String tipoD,String numDoc,String nombre,String apellido,String fecha,String correo, String telefono ,String ciudad,String direccion,String formacion)
    {
        tipoDoc = tipoD;
        documento = numDoc;
        nombres = nombre;
        apellidos = apellido;
        nacimiento = fecha;
        this.correo = correo;
        this.telefono = (telefono.isBlank() ? null : telefono);
        this.ciudad = ciudad;
        this.direccion = direccion;
        this.formacion = formacion;
    }

    public String registrarAprendiz(){
        try{
            Connection conexion = DriverManager.getConnection("jdbc:mysql://localhost:3306/sena",
             "root",
             "");
            PreparedStatement insertar = conexion.prepareStatement("call aprendiz_registrar(?,?,?,?,?,?,?,?,?,?)");
            insertar.setString(1, tipoDoc);
            insertar.setString(2, documento);
            insertar.setString(3, nombres);
            insertar.setString(4, apellidos);
            insertar.setString(5, nacimiento);
            insertar.setString(6, correo);
            insertar.setString(7, telefono);
            insertar.setString(8, ciudad);
            insertar.setString(9, direccion);
            insertar.setString(10, formacion);
            insertar.executeUpdate();
            insertar.close();
            conexion.close();
            return "Aprendiz registrado exitosamente";
        }
        catch(SQLException e){
            return "Detalles del error: " + e.getMessage();
        }
    }

    public ArrayList<Object> consultarAprendiz() {

        ArrayList<Object> todos = new ArrayList<>();

        try {
            Connection conexion = DriverManager.getConnection(
                "jdbc:mysql://localhost:3306/sena", "root", "");

            CallableStatement sentencia = conexion.prepareCall("call aprendiz_consultar_todos");

            ResultSet datos = sentencia.executeQuery();

            while (datos.next()) {
                todos.add(new Object[] {
                    datos.getString("id"),
                    datos.getString("tipo_documento"),
                    datos.getString("num_documento"),
                    datos.getString("nombres"),
                    datos.getString("apellidos"),
                    datos.getString("correo"),
                    datos.getString("telefono")
                });
            }
            sentencia.close();
            conexion.close();

        } catch (SQLException e) {
            todos.add("Detalles de error: " + e.getMessage());
        }
        return todos;
}

public ArrayList<Object> consultarAprendizEspecifica(String ID) {

        ArrayList<Object> resultados = new ArrayList<>();

        try {
            Connection conexion = DriverManager.getConnection(
                "jdbc:mysql://localhost:3306/sena", "root", "");

            CallableStatement sentencia = conexion.prepareCall("call aprendiz_consultar_especifica(?)");
            sentencia.setString(1, ID);
            
            ResultSet datos = sentencia.executeQuery();

            while (datos.next()) {
                resultados.add(new Object[] {
                    datos.getString("id"),
                    datos.getString("tipo_documento"),
                    datos.getString("num_documento"),
                    datos.getString("nombres"),
                    datos.getString("apellidos"),
                    datos.getString("fecha_nacimiento"),
                    datos.getString("correo"),
                    datos.getString("telefono"),
                    datos.getString("ciudad"),
                    datos.getString("direccion"),
                    datos.getString("nivel_educativo"),
                    datos.getString("fecha_registro")
                });
            }
            sentencia.close();
            conexion.close();

        } catch (SQLException e) {
            resultados.add("Detalles de error: " + e.getMessage());
        }
        return resultados;
}

    public String modificarAprendiz(String ID){
        try{
            Connection conexion = DriverManager.getConnection("jdbc:mysql://localhost:3306/sena",
             "root",
             "");
            PreparedStatement insertar = conexion.prepareStatement("call aprendiz_actualizar(?,?,?,?,?,?,?,?,?,?,?)");
            insertar.setString(1, ID);
            insertar.setString(2, tipoDoc);
            insertar.setString(3, documento);
            insertar.setString(4, nombres);
            insertar.setString(5, apellidos);
            insertar.setString(6, nacimiento);
            insertar.setString(7, correo);
            insertar.setString(8, telefono);
            insertar.setString(9, ciudad);
            insertar.setString(10, direccion);
            insertar.setString(11, formacion);
            insertar.executeUpdate();
            insertar.close();
            conexion.close();
            return "Aprendiz modificado exitosamente";
        }
        catch(SQLException e){
            return "Detalles del error: " + e.getMessage();
        }
    }

        public String eliminarAprendiz(String ID){
        try{
            Connection conexion = DriverManager.getConnection("jdbc:mysql://localhost:3306/sena",
             "root",
             "");
            PreparedStatement insertar = conexion.prepareStatement("call eliminar_aprendiz(?)");
            insertar.setString(1, ID);
            insertar.executeUpdate();
            insertar.close();
            conexion.close();
            return "Aprendiz inactivado exitosamente";
        }
        catch(SQLException e){
            return "Detalles del error: " + e.getMessage();
        }
    }

}