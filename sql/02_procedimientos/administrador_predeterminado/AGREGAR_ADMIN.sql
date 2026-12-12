-- # Modulo: administrador_predeterminado | Procedimiento: AGREGAR_ADMIN
-- # Crea el administrador predeterminado (usa INSERTAR_ADMINISTRADOR).
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS AGREGAR_ADMIN;

DELIMITER $$

-- # Crea el administrador predeterminado cuando no hay ningun usuario en el sistema.
-- # Parametros: p_password -> hash de la contraseña (Java la cifra antes de llamar);
-- # p_estado -> estado inicial de la cuenta (TRUE/FALSE).
-- # Los demas datos (nombre, documento, telefono, correo, direccion, profesion)
-- # van fijos dentro del procedimiento.
CREATE PROCEDURE AGREGAR_ADMIN(
    IN p_password VARCHAR(255),
    IN p_estado BOOLEAN
)
BEGIN

    -- # Guardara el ID que MySQL le asigne al usuario recien insertado
    DECLARE nuevo_user_id SMALLINT UNSIGNED;

    -- # Inserta el usuario administrador con los datos predeterminados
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

    -- # LAST_INSERT_ID() devuelve el ID autoincremental del ultimo INSERT de esta conexion
    SET nuevo_user_id = LAST_INSERT_ID();

    -- # Le asigna el rol de administrador llamando al otro procedimiento
    CALL INSERTAR_ADMINISTRADOR(nuevo_user_id);

END $$

DELIMITER ;
