-- Ejecutar sobre la base de datos existente, despues de seleccionar qrdi.
-- Reemplaza los procedimientos usados por el inicio de sesion y seleccion de roles.
USE qrdi;

DROP PROCEDURE IF EXISTS VALIDACION_USUARIOS;
DROP PROCEDURE IF EXISTS SELECCION_ROL;
DROP PROCEDURE IF EXISTS CONSULTAR_ROL;
DROP PROCEDURE IF EXISTS REVISION_USUARIOS;
DROP PROCEDURE IF EXISTS INSERTAR_ADMINISTRADOR;
DROP PROCEDURE IF EXISTS AGREGAR_ADMIN;

DELIMITER $$

CREATE PROCEDURE VALIDACION_USUARIOS(
    IN correo VARCHAR(100)
)
BEGIN
    SELECT User_ID, User_Password, User_Estate
    FROM USERS
    WHERE Email_Address = correo;
END $$

CREATE PROCEDURE SELECCION_ROL(
    IN userId SMALLINT UNSIGNED,
    IN rolId SMALLINT UNSIGNED
)
BEGIN
    SELECT R.Rol_ID, R.Rol_name
    FROM USER_ROLES UR
    JOIN ROLES R ON UR.Rol_ID = R.Rol_ID
    WHERE UR.User_ID = userId
      AND UR.Rol_ID = rolId;
END $$

CREATE PROCEDURE CONSULTAR_ROL(
    IN user_Id SMALLINT UNSIGNED
)
BEGIN
    SELECT R.Rol_ID, R.Rol_name
    FROM USER_ROLES UR
    JOIN ROLES R ON UR.Rol_ID = R.Rol_ID
    WHERE UR.User_ID = user_Id
    ORDER BY R.Rol_ID;
END $$

CREATE PROCEDURE REVISION_USUARIOS()
BEGIN
    SELECT COUNT(*) FROM USERS;
END $$

CREATE PROCEDURE INSERTAR_ADMINISTRADOR(
    IN user_Id SMALLINT UNSIGNED
)
BEGIN
    INSERT INTO USER_ROLES (User_ID, Rol_ID)
    VALUES (user_Id, 1);
END $$

CREATE PROCEDURE AGREGAR_ADMIN(
    IN p_password VARCHAR(255),
    IN p_estado BOOLEAN
)
BEGIN
    DECLARE nuevo_user_id SMALLINT UNSIGNED;

    INSERT INTO USERS (
        User_Name,
        ID_Number,
        Phone_Number,
        User_Password,
        Email_Address,
        User_Address,
        Profession,
        User_Estate
    )
    VALUES (
        'Administrador1',
        '12345678',
        '311111111',
        p_password,
        'brayitanpardos2076@gmail.com',
        'Bogotá',
        'Administrador',
        p_estado
    );

    SET nuevo_user_id = LAST_INSERT_ID();
    CALL INSERTAR_ADMINISTRADOR(nuevo_user_id);
END $$

DELIMITER ;
