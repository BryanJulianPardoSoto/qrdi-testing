package qrdi.java.models;

import com.fasterxml.jackson.annotation.JsonProperty;

public class Rol {

    // Atributos del rol de usuario.

    private int rolId;
    private String rolName;

    // Constructor de la clase Rol. Inicializa el ID y el nombre del rol.

    public Rol(int rolId, String rolName) {

        this.rolId = rolId;
        this.rolName = rolName;
    }

    // Getters para los atributos del rol. Se utilizan anotaciones JSON para mantener la compatibilidad con login.js.

    @JsonProperty("Rol_ID")
    public int getRolId() {
        return rolId;
    }

    // Getter para el ID del rol.

    @JsonProperty("Rol_name")
    public String getRolName() {
        return rolName;
    }
}
