-- # Datos semilla obligatorios. INSERT IGNORE permite re-ejecutarlo sin duplicar.
-- # El Rol_ID 1 (Administrador) esta fijo en INSERTAR_ADMINISTRADOR.
-- # El administrador predeterminado NO se inserta aqui: lo crea Java (AGREGAR_ADMIN)
-- # con la contrasena cifrada en BCrypt cuando la tabla USERS esta vacia.
INSERT IGNORE INTO ROLES (Rol_ID, Rol_name) VALUES
    (1, 'Administrador'),
    (2, 'Coordinación Admin'),
    (3, 'Coordinador'),
    (4, 'Recepción'),
    (5, 'Instructor');
