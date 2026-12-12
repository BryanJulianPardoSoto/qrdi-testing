-- # Procedimientos almacenados para la base de datos qrdi.
-- # Generado a partir de sql/02_procedimientos/ en el orden de _todos.sql.
-- # Ejecutar despues de database_Script.sql.
-- # Se puede ejecutar completo varias veces: cada procedimiento se elimina y se vuelve a crear.
USE qrdi;

-- #================================================================
-- # CONSULTAR_ROL
-- #================================================================

-- # Modulo: inicio_sesion | Procedimiento: CONSULTAR_ROL
-- # Lista los roles de un usuario.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS CONSULTAR_ROL;

DELIMITER $$

-- # Lista todos los roles de un usuario.
-- # Parametro: user_Id -> usuario ya validado.
-- # Devuelve: ID y nombre de cada rol. Java usa la cantidad de filas para decidir
-- # si entra directo (1 rol) o si muestra el selector de roles (varios).
CREATE PROCEDURE CONSULTAR_ROL(
    IN user_Id SMALLINT UNSIGNED
)
BEGIN

    SELECT R.Rol_ID, R.Rol_name
    FROM USER_ROLES UR

    -- # Une con ROLES para obtener el nombre de cada rol asignado
    JOIN ROLES R ON UR.Rol_ID = R.Rol_ID
    WHERE UR.User_ID = user_Id

    -- # Orden fijo por ID para que el selector siempre muestre los roles igual
    ORDER BY R.Rol_ID;

END $$

DELIMITER ;


-- #================================================================
-- # SELECCION_ROL
-- #================================================================

-- # Modulo: inicio_sesion | Procedimiento: SELECCION_ROL
-- # Confirma que el usuario tiene el rol elegido.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS SELECCION_ROL;

DELIMITER $$

-- # Confirma que el usuario realmente tiene asignado el rol que eligio.
-- # Parametros: userId -> usuario que inicio sesion; rolId -> rol elegido en el <select>.
-- # Devuelve: una fila (ID y nombre del rol) si la pareja usuario-rol existe en USER_ROLES;
-- # si no existe devuelve vacio, asi nadie puede entrar con un rol que no le pertenece.
CREATE PROCEDURE SELECCION_ROL(
    IN userId SMALLINT UNSIGNED,
    IN rolId SMALLINT UNSIGNED
)
BEGIN

    SELECT R.Rol_ID, R.Rol_name

    -- # USER_ROLES es la tabla intermedia usuario-rol (relacion muchos a muchos)
    FROM USER_ROLES UR

    -- # Une con ROLES para traer tambien el nombre del rol
    JOIN ROLES R ON UR.Rol_ID = R.Rol_ID

    -- # Solo el usuario indicado y solo el rol indicado
    WHERE UR.User_ID = userId
      AND UR.Rol_ID = rolId;

END $$

DELIMITER ;


-- #================================================================
-- # VALIDACION_USUARIOS
-- #================================================================

-- # Modulo: inicio_sesion | Procedimiento: VALIDACION_USUARIOS
-- # Validacion de usuarios por correo (login).
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS VALIDACION_USUARIOS;

DELIMITER $$

-- # Busca al usuario por correo para el inicio de sesion.
-- # Parametro: correo -> correo digitado en el formulario de ingreso.
-- # Devuelve: ID, hash de la contraseña y estado de la cuenta (BOOLEAN).
-- # Si el correo no existe no devuelve filas (Java lo interpreta como credenciales invalidas).
-- # La contraseña NO se compara aqui: Java compara lo digitado contra el hash con BCrypt.
CREATE PROCEDURE VALIDACION_USUARIOS(
    IN correo VARCHAR(100)
)
BEGIN

    -- # Columnas que necesita Java para validar el ingreso
    SELECT User_ID, User_Password, User_Estate
    FROM USERS

    -- # Filtra por el correo recibido como parametro
    WHERE Email_Address = correo;

END $$

DELIMITER ;


-- #================================================================
-- # AGREGAR_ADMIN
-- #================================================================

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


-- #================================================================
-- # INSERTAR_ADMINISTRADOR
-- #================================================================

-- # Modulo: administrador_predeterminado | Procedimiento: INSERTAR_ADMINISTRADOR
-- # Asigna el rol Administrador a un usuario.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS INSERTAR_ADMINISTRADOR;

DELIMITER $$

-- # Asigna el rol de administrador a un usuario.
-- # Parametro: user_Id -> usuario que recibira el rol.
-- # No devuelve datos, solo inserta. Lo llama AGREGAR_ADMIN justo despues de crear al usuario.
CREATE PROCEDURE INSERTAR_ADMINISTRADOR(
    IN user_Id SMALLINT UNSIGNED
)
BEGIN

    -- # El 1 es el ID fijo del rol Administrador en la tabla ROLES
    INSERT INTO USER_ROLES (User_ID, Rol_ID)
    VALUES (user_Id, 1);

END $$

DELIMITER ;


-- #================================================================
-- # REVISION_USUARIOS
-- #================================================================

-- # Modulo: administrador_predeterminado | Procedimiento: REVISION_USUARIOS
-- # Cuenta los usuarios registrados.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS REVISION_USUARIOS;

DELIMITER $$

-- # Cuenta cuantos usuarios hay registrados.
-- # Sin parametros. Devuelve una sola fila con un numero.
-- # Java lo usa (tablaUsuariosVacia) para saber si la tabla esta vacia y, en ese caso,
-- # crear el administrador predeterminado.
CREATE PROCEDURE REVISION_USUARIOS()
BEGIN

    SELECT COUNT(*) FROM USERS;

END $$

DELIMITER ;


-- #================================================================
-- # ACTUALIZAR_CONTRASENA
-- #================================================================

-- # Modulo: recuperacion_contrasena | Procedimiento: ACTUALIZAR_CONTRASENA
-- # Paso 3: cambia la contrasena con el token.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS ACTUALIZAR_CONTRASENA;

DELIMITER $$

-- # Tercer y ultimo paso: cambia la contraseña usando el token obtenido al verificar el codigo.
-- # Parametros: p_token -> token guardado por VERIFICAR_CODIGO; p_password_hash -> contraseña nueva ya cifrada (BCrypt).
-- # Devuelve una fila con 'resultado': 1 = contraseña cambiada, 0 = token invalido, vencido o ya usado.
CREATE PROCEDURE ACTUALIZAR_CONTRASENA(
    IN p_token VARCHAR(255),
    IN p_password_hash VARCHAR(255)
)
BEGIN

    -- # ID del usuario dueño de la solicitud (NULL mientras no se encuentre)
    DECLARE v_id_usuario SMALLINT UNSIGNED DEFAULT NULL;

    -- # ID de la solicitud de recuperacion encontrada (NULL si no hay ninguna valida)
    DECLARE v_id_recuperacion INT DEFAULT NULL;

    -- # Si el SELECT ... INTO no encuentra filas, deja el ID en NULL en lugar de fallar
    DECLARE CONTINUE HANDLER FOR NOT FOUND
        SET v_id_recuperacion = NULL;

    -- # Declara manejador de errores para excepciones SQL
    DECLARE EXIT HANDLER FOR SQLEXCEPTION

    -- # Ejecuta instrucciones al detectar errores
    BEGIN

        -- # Cancela cambios que la transaccion no confirme
        ROLLBACK;

        -- # Vuelve a enviar el error para informar la excepcion SQL
        RESIGNAL;

    -- # Cierra ejecucion de instrucciones
    END;


    -- # Inicio de transaccion: cambiar la contraseña y marcar el token como usado
    -- # deben ocurrir juntos o ninguno
    START TRANSACTION;

    -- # Buscar una solicitud verificada y aún vigente.
    -- # Exige que el token coincida, que ya este VERIFICADO (codigo bien digitado)
    -- # y que no haya vencido. FOR UPDATE bloquea la fila mientras dura la transaccion.
    SELECT Recover_ID, User_ID
    INTO v_id_recuperacion, v_id_usuario
    FROM RECOVER_PASSWORD
    WHERE Authorization_Token = p_token
      AND Estate = 'VERIFICADO'
      AND Expire_Date > NOW()
    ORDER BY Recover_ID DESC
    LIMIT 1
    FOR UPDATE;


    -- # Si se encontro una solicitud valida, procede con el cambio
    IF v_id_recuperacion IS NOT NULL THEN

        -- # Actualizar la contraseña del usuario.
        -- # Guarda el hash nuevo (nunca la contraseña en texto plano)
        UPDATE USERS
        SET User_Password = p_password_hash
        WHERE User_ID = v_id_usuario;

        -- # Marcar la solicitud como utilizada.
        -- # Con 'UTILIZADO' el mismo token no puede volver a usarse
        UPDATE RECOVER_PASSWORD
        SET Estate = 'UTILIZADO'
        WHERE Recover_ID = v_id_recuperacion;

        COMMIT;

        SELECT 1 AS resultado;

    ELSE

        -- # No habia solicitud valida: no se cambia nada
        ROLLBACK;

        SELECT 0 AS resultado;

    END IF;

END $$

DELIMITER ;


-- #================================================================
-- # INSERTAR_TOKEN
-- #================================================================

-- # Modulo: recuperacion_contrasena | Procedimiento: INSERTAR_TOKEN
-- # Paso 1: registra el codigo de recuperacion.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS INSERTAR_TOKEN;

DELIMITER $$

-- # Genera una nueva solicitud de recuperacion con su codigo de 6 digitos.
-- # Parametros: p_user_id -> usuario que recupera; p_recovery_code -> codigo enviado por correo;
-- # p_fecha_expiracion -> fecha limite del codigo (Java la calcula como ahora + 5 minutos).
-- # Se hace en una transaccion para que o se haga todo o no se haga nada:
-- # invalidar las solicitudes viejas e insertar la nueva.
CREATE PROCEDURE INSERTAR_TOKEN(
    IN p_user_id INT,
    IN p_recovery_code VARCHAR(6),
    IN p_fecha_expiracion DATETIME
)
BEGIN

    -- # Declara variable local para almacenar id de usuario
    DECLARE v_user_id SMALLINT UNSIGNED;

    -- # Declara manejador de errores para excepciones SQL
    DECLARE EXIT HANDLER FOR SQLEXCEPTION

    -- # Ejecuta instrucciones al detectar errores
    BEGIN

        -- # Cancela cambios que la transaccion no confirme
        ROLLBACK;

        -- # Vuelve a enviar el error para informar la excepcion SQL
        RESIGNAL;

    -- # Cierra ejecucion de instrucciones
    END;


    -- # Inicio de transaccion
    START TRANSACTION;

    -- # Consulta tabla USERS, valida id con el parametro y bloquea el registro
    -- # para evitar modificaciones mientras la transaccion siga activa
    -- # (v_user_id solo recibe el resultado; lo importante aqui es el bloqueo FOR UPDATE,
    -- # que evita solicitudes simultaneas del mismo usuario)
    SELECT User_ID INTO v_user_id
    FROM USERS
    WHERE User_ID = p_user_id
    FOR UPDATE;

    -- # Modificacion de registros en tabla RECOVER_PASSWORD, cambia el estado a 'INVALIDADO' y
    -- # valida id de usuario con el parametro y el estado lo modifica si contiene 'PENDIENTE', 'VERIFICADO'
    -- # (asi solo queda un codigo vigente por usuario: el mas reciente)
    UPDATE RECOVER_PASSWORD
    SET Estate = 'INVALIDADO'
    WHERE User_ID = p_user_id
      AND Estate IN ('PENDIENTE', 'VERIFICADO');

    -- # Añade un nuevo registro
    -- # (nace en estado 'PENDIENTE' hasta que el usuario digite bien el codigo)
    INSERT INTO RECOVER_PASSWORD (User_ID, Recover_Code, Estate, Expire_Date)
    VALUES (p_user_id, p_recovery_code, 'PENDIENTE', p_fecha_expiracion);

    -- # Confirmacion de la transaccion
    COMMIT;

END $$

DELIMITER ;


-- #================================================================
-- # RECOVER_PASSWORD_SEARCH_USER
-- #================================================================

-- # Modulo: recuperacion_contrasena | Procedimiento: RECOVER_PASSWORD_SEARCH_USER
-- # Paso 1: busca la cuenta por correo.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS RECOVER_PASSWORD_SEARCH_USER;

DELIMITER $$

-- # Primer paso de la recuperacion: busca la cuenta asociada al correo digitado.
-- # Parametro: email -> correo que el usuario escribio para recuperar la contraseña.
-- # Devuelve: ID, correo y nombre (el nombre se usa en el saludo del correo con el codigo).
-- # Si no existe devuelve vacio y Java responde sin enviar nada.
CREATE PROCEDURE RECOVER_PASSWORD_SEARCH_USER(
    IN email VARCHAR(150)
)
BEGIN

    SELECT User_ID, Email_Address, User_Name
    FROM USERS

    -- # LIMIT 1 asegura una sola fila aunque hubiera correos repetidos
    WHERE Email_Address = email
    LIMIT 1;

END $$

DELIMITER ;


-- #================================================================
-- # VERIFICAR_CODIGO
-- #================================================================

-- # Modulo: recuperacion_contrasena | Procedimiento: VERIFICAR_CODIGO
-- # Paso 2: verifica el codigo y guarda el token.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS VERIFICAR_CODIGO;

DELIMITER $$

-- # Segundo paso: revisa si el codigo digitado es el correcto y esta vigente.
-- # Parametros: p_correo -> correo del usuario; p_codigo -> codigo que digito;
-- # p_token -> token de autorizacion generado por la aplicacion, que se guarda si el codigo es correcto
-- # y que luego se exige para cambiar la contraseña.
-- # Devuelve una fila con 'resultado': 1 = codigo correcto, 0 = incorrecto, vencido o sin solicitud.
-- # Cada intento fallido suma 1; al llegar a 5 la solicitud se invalida.
CREATE PROCEDURE VERIFICAR_CODIGO(
    IN p_correo VARCHAR(100),
    IN p_codigo VARCHAR(255),
    IN p_token VARCHAR(255)
)
BEGIN

    -- # ID de la solicitud de recuperacion encontrada (NULL si no hay ninguna valida)
    DECLARE v_id_recuperacion INT DEFAULT NULL;

    -- # Codigo guardado en la base de datos para esa solicitud
    DECLARE v_codigo VARCHAR(255);

    -- # Si el SELECT ... INTO no encuentra filas, deja el ID en NULL en lugar de fallar
    -- # (mas abajo eso se traduce en resultado = 0)
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_id_recuperacion = NULL;

    -- # Ante cualquier error SQL: deshace los cambios y reenvia el error a Java
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;


    START TRANSACTION;

    -- # Busca la solicitud mas reciente del correo que siga PENDIENTE y no haya vencido.
    -- # FOR UPDATE bloquea la fila para que dos verificaciones simultaneas no choquen.
    SELECT rp.Recover_ID, rp.Recover_Code INTO v_id_recuperacion, v_codigo
    FROM RECOVER_PASSWORD rp
    INNER JOIN USERS u ON u.User_ID = rp.User_ID
    WHERE u.Email_Address = p_correo
      AND rp.Estate = 'PENDIENTE'
      AND rp.Expire_Date > NOW()
    ORDER BY rp.Recover_ID DESC
    LIMIT 1
    FOR UPDATE;


    -- # Caso exitoso: existe la solicitud y el codigo coincide.
    -- # BINARY compara exactamente (sin ignorar mayusculas/minusculas).
    IF v_id_recuperacion IS NOT NULL AND BINARY v_codigo = BINARY p_codigo THEN

        -- # Guarda el token y marca la solicitud como VERIFICADO
        UPDATE RECOVER_PASSWORD
        SET Authorization_Token = p_token,
            Estate = 'VERIFICADO'
        WHERE Recover_ID = v_id_recuperacion;

        COMMIT;

        SELECT 1 AS resultado;

    ELSE

        -- # Caso fallido: si habia solicitud valida, el codigo estaba mal, asi que cuenta el intento
        IF v_id_recuperacion IS NOT NULL THEN

            -- # Si este intento es el quinto (Intentos + 1 >= 5) pasa a INVALIDADO;
            -- # se usa Intentos + 1 porque en el UPDATE Intentos todavia tiene el valor anterior
            -- # cuando se evalua el Estate. Luego suma el intento.
            UPDATE RECOVER_PASSWORD
            SET Estate = IF(Intentos + 1 >= 5, 'INVALIDADO', Estate),
                Intentos = Intentos + 1
            WHERE Recover_ID = v_id_recuperacion;

        END IF;

        -- # Se confirma igualmente para que el intento fallido quede guardado
        COMMIT;

        SELECT 0 AS resultado;

    END IF;

END $$

DELIMITER ;


-- #================================================================
-- # PRODUCTS_ACTUALIZAR
-- #================================================================

-- # Modulo: inventario | Procedimiento: PRODUCTS_ACTUALIZAR
-- # Modifica un producto del catalogo.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.
-- # Fuente: misma version que qrdi.java/Scripts_BD/actualizar_productos.sql (mantener ambas iguales).

DROP PROCEDURE IF EXISTS PRODUCTS_ACTUALIZAR;

DELIMITER $$

-- # Modifica nombre, tipo y descripcion de un producto del catalogo.
CREATE PROCEDURE PRODUCTS_ACTUALIZAR(
    IN p_product_id BIGINT UNSIGNED,
    IN p_product_name VARCHAR(50),
    IN p_product_type VARCHAR(30),
    IN p_product_description VARCHAR(80)
)
BEGIN
    IF EXISTS (
        SELECT 1 FROM PRODUCTS
        WHERE Product_Name = p_product_name
          AND Product_ID <> p_product_id
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Ya existe un producto con ese nombre.';
    END IF;

    UPDATE PRODUCTS
    SET Product_Name = p_product_name,
        Product_Type = p_product_type,
        Product_Description = p_product_description
    WHERE Product_ID = p_product_id;
END $$

DELIMITER ;


-- #================================================================
-- # PRODUCTS_CONSULTAR
-- #================================================================

-- # Modulo: inventario | Procedimiento: PRODUCTS_CONSULTAR
-- # Lista el catalogo de productos.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.
-- # Fuente: misma version que qrdi.java/Scripts_BD/actualizar_productos.sql (mantener ambas iguales).

DROP PROCEDURE IF EXISTS PRODUCTS_CONSULTAR;

DELIMITER $$

-- # Lista todo el catalogo de productos ordenado por tipo y nombre.
CREATE PROCEDURE PRODUCTS_CONSULTAR()
BEGIN
    SELECT Product_ID,
           Product_Name,
           Product_Type,
           Product_Description,
           Pair_Group
    FROM PRODUCTS
    ORDER BY Product_Type, Product_Name;
END $$

DELIMITER ;


-- #================================================================
-- # PRODUCTS_REGISTRAR
-- #================================================================

-- # Modulo: inventario | Procedimiento: PRODUCTS_REGISTRAR
-- # Agrega un producto al catalogo.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.
-- # Fuente: misma version que qrdi.java/Scripts_BD/actualizar_productos.sql (mantener ambas iguales).

DROP PROCEDURE IF EXISTS PRODUCTS_REGISTRAR;

DELIMITER $$

-- # Agrega un producto al catalogo.
CREATE PROCEDURE PRODUCTS_REGISTRAR(
    IN p_product_name VARCHAR(50),
    IN p_product_type VARCHAR(30),
    IN p_product_description VARCHAR(80)
)
BEGIN
    IF EXISTS (
        SELECT 1 FROM PRODUCTS
        WHERE Product_Name = p_product_name
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Ya existe un producto con ese nombre.';
    END IF;

    INSERT INTO PRODUCTS (Product_Name, Product_Type, Product_Description)
    VALUES (p_product_name, p_product_type, p_product_description);
END $$

DELIMITER ;


-- #================================================================
-- # INVENTORY_ACTUALIZAR
-- #================================================================

-- # Modulo: inventario | Procedimiento: INVENTORY_ACTUALIZAR
-- # Actualiza cantidad, descripcion y estado; sincroniza la pareja (Pair_Group).
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.
-- # Fuente: misma version que qrdi.java/Scripts_BD/actualizar_inventario.sql (mantener ambas iguales).

DROP PROCEDURE IF EXISTS INVENTORY_ACTUALIZAR;

DELIMITER $$

-- # Actualiza los datos y deja el creador original sin modificarlo.
CREATE PROCEDURE INVENTORY_ACTUALIZAR(
    IN p_inventory_id BIGINT UNSIGNED,
    IN p_updated_by_user_id SMALLINT UNSIGNED,
    IN p_quantity INT,
    IN p_product_description VARCHAR(1000),
    IN p_product_state ENUM('Buen estado', 'Mal estado')
)
BEGIN
    DECLARE v_ambiente SMALLINT UNSIGNED DEFAULT NULL;
    DECLARE v_product BIGINT UNSIGNED DEFAULT NULL;
    DECLARE v_pair_group VARCHAR(30) DEFAULT NULL;

    SELECT I.Classroom_ID, I.Product_ID, P.Pair_Group
    INTO v_ambiente, v_product, v_pair_group
    FROM INVENTORIES AS I
    INNER JOIN PRODUCTS AS P ON P.Product_ID = I.Product_ID
    WHERE I.Inventory_ID = p_inventory_id
      AND I.Is_Active = TRUE;

    -- # Si no se encontro (no existe o ya fue eliminado), se avisa en vez de responder "exitosamente".
    IF v_product IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El inventario no existe o fue eliminado.';
    END IF;

    UPDATE INVENTORIES
    SET Updated_By_User_ID = p_updated_by_user_id,
        Quantity = p_quantity,
        Product_Description = p_product_description,
        Product_State = p_product_state
    WHERE Inventory_ID = p_inventory_id
      AND Is_Active = TRUE;

    IF v_pair_group IS NOT NULL THEN
        UPDATE INVENTORIES AS I
        INNER JOIN PRODUCTS AS P ON P.Product_ID = I.Product_ID
        SET I.Quantity = p_quantity,
            I.Updated_By_User_ID = p_updated_by_user_id
        WHERE I.Classroom_ID = v_ambiente
          AND I.Is_Active = TRUE
          AND P.Pair_Group = v_pair_group
          AND I.Product_ID <> v_product;
    END IF;
END $$

DELIMITER ;


-- #================================================================
-- # INVENTORY_CONSULTAR
-- #================================================================

-- # Modulo: inventario | Procedimiento: INVENTORY_CONSULTAR
-- # Lista los inventarios activos.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.
-- # Fuente: misma version que qrdi.java/Scripts_BD/actualizar_inventario.sql (mantener ambas iguales).

DROP PROCEDURE IF EXISTS INVENTORY_CONSULTAR;

DELIMITER $$

CREATE PROCEDURE INVENTORY_CONSULTAR()
BEGIN
    SELECT I.Inventory_ID,
           I.User_ID,
           Creador.User_Name AS Created_By_User_Name,
           I.Updated_By_User_ID,
           Editor.User_Name AS Updated_By_User_Name,
           I.Classroom_ID,
           I.Product_ID,
           P.Product_Name,
           P.Product_Type,
           I.Quantity,
           I.Product_Description,
           I.Product_State,
           I.Created_At,
           I.Updated_At
    FROM INVENTORIES AS I
    INNER JOIN PRODUCTS AS P ON P.Product_ID = I.Product_ID
    INNER JOIN USERS AS Creador ON Creador.User_ID = I.User_ID
    LEFT JOIN USERS AS Editor ON Editor.User_ID = I.Updated_By_User_ID
    WHERE I.Is_Active = TRUE
    ORDER BY I.Inventory_ID DESC;
END $$

DELIMITER ;


-- #================================================================
-- # INVENTORY_CONSULTAR_AMBIENTE
-- #================================================================

-- # Modulo: inventario | Procedimiento: INVENTORY_CONSULTAR_AMBIENTE
-- # Lista los inventarios activos de un ambiente.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.
-- # Fuente: misma version que qrdi.java/Scripts_BD/actualizar_inventario.sql (mantener ambas iguales).

DROP PROCEDURE IF EXISTS INVENTORY_CONSULTAR_AMBIENTE;

DELIMITER $$

CREATE PROCEDURE INVENTORY_CONSULTAR_AMBIENTE(
    IN p_ambiente_id SMALLINT UNSIGNED
)
BEGIN
    SELECT I.Inventory_ID,
           I.User_ID,
           Creador.User_Name AS Created_By_User_Name,
           I.Updated_By_User_ID,
           Editor.User_Name AS Updated_By_User_Name,
           I.Classroom_ID,
           I.Product_ID,
           P.Product_Name,
           P.Product_Type,
           I.Quantity,
           I.Product_Description,
           I.Product_State,
           I.Created_At,
           I.Updated_At
    FROM INVENTORIES AS I
    INNER JOIN PRODUCTS AS P ON P.Product_ID = I.Product_ID
    INNER JOIN USERS AS Creador ON Creador.User_ID = I.User_ID
    LEFT JOIN USERS AS Editor ON Editor.User_ID = I.Updated_By_User_ID
    WHERE I.Classroom_ID = p_ambiente_id
      AND I.Is_Active = TRUE
    ORDER BY P.Product_Type, P.Product_Name;
END $$

DELIMITER ;


-- #================================================================
-- # INVENTORY_CONSULTAR_ESPE
-- #================================================================

-- # Modulo: inventario | Procedimiento: INVENTORY_CONSULTAR_ESPE
-- # Consulta un inventario por ID.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.
-- # Fuente: misma version que qrdi.java/Scripts_BD/actualizar_inventario.sql (mantener ambas iguales).

DROP PROCEDURE IF EXISTS INVENTORY_CONSULTAR_ESPE;

DELIMITER $$

CREATE PROCEDURE INVENTORY_CONSULTAR_ESPE(
    IN p_inventory_id BIGINT UNSIGNED
)
BEGIN
    SELECT I.Inventory_ID,
           I.User_ID,
           Creador.User_Name AS Created_By_User_Name,
           I.Updated_By_User_ID,
           Editor.User_Name AS Updated_By_User_Name,
           I.Classroom_ID,
           I.Product_ID,
           P.Product_Name,
           P.Product_Type,
           I.Quantity,
           I.Product_Description,
           I.Product_State,
           I.Created_At,
           I.Updated_At
    FROM INVENTORIES AS I
    INNER JOIN PRODUCTS AS P ON P.Product_ID = I.Product_ID
    INNER JOIN USERS AS Creador ON Creador.User_ID = I.User_ID
    LEFT JOIN USERS AS Editor ON Editor.User_ID = I.Updated_By_User_ID
    WHERE I.Inventory_ID = p_inventory_id
      AND I.Is_Active = TRUE;
END $$

DELIMITER ;


-- #================================================================
-- # INVENTORY_CONSULTAR_PRODUCTO
-- #================================================================

-- # Modulo: inventario | Procedimiento: INVENTORY_CONSULTAR_PRODUCTO
-- # Lista en que ambientes esta un producto del catalogo.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.
-- # Fuente: misma version que qrdi.java/Scripts_BD/actualizar_inventario.sql (mantener ambas iguales).

DROP PROCEDURE IF EXISTS INVENTORY_CONSULTAR_PRODUCTO;

DELIMITER $$

CREATE PROCEDURE INVENTORY_CONSULTAR_PRODUCTO(
    IN p_product_id BIGINT UNSIGNED
)
BEGIN
    SELECT I.Inventory_ID,
           I.User_ID,
           Creador.User_Name AS Created_By_User_Name,
           I.Updated_By_User_ID,
           Editor.User_Name AS Updated_By_User_Name,
           I.Classroom_ID,
           I.Product_ID,
           P.Product_Name,
           P.Product_Type,
           I.Quantity,
           I.Product_Description,
           I.Product_State,
           I.Created_At,
           I.Updated_At
    FROM INVENTORIES AS I
    INNER JOIN PRODUCTS AS P ON P.Product_ID = I.Product_ID
    INNER JOIN USERS AS Creador ON Creador.User_ID = I.User_ID
    LEFT JOIN USERS AS Editor ON Editor.User_ID = I.Updated_By_User_ID
    WHERE I.Product_ID = p_product_id
      AND I.Is_Active = TRUE
    ORDER BY I.Classroom_ID;
END $$

DELIMITER ;


-- #================================================================
-- # INVENTORY_ELIMINAR
-- #================================================================

-- # Modulo: inventario | Procedimiento: INVENTORY_ELIMINAR
-- # Desactivacion logica de un inventario.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.
-- # Fuente: misma version que qrdi.java/Scripts_BD/actualizar_inventario.sql (mantener ambas iguales).

DROP PROCEDURE IF EXISTS INVENTORY_ELIMINAR;

DELIMITER $$

CREATE PROCEDURE INVENTORY_ELIMINAR(
    IN p_inventory_id BIGINT UNSIGNED,
    IN p_updated_by_user_id SMALLINT UNSIGNED
)
BEGIN
    -- # Evita responder "desactivado exitosamente" cuando no hay nada que desactivar.
    IF NOT EXISTS (
        SELECT 1 FROM INVENTORIES
        WHERE Inventory_ID = p_inventory_id AND Is_Active = TRUE
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El inventario no existe o ya fue eliminado.';
    END IF;

    UPDATE INVENTORIES
    SET Is_Active = FALSE,
        Updated_By_User_ID = p_updated_by_user_id
    WHERE Inventory_ID = p_inventory_id
      AND Is_Active = TRUE;
END $$

DELIMITER ;


-- #================================================================
-- # INVENTORY_REGISTRAR
-- #================================================================

-- # Modulo: inventario | Procedimiento: INVENTORY_REGISTRAR
-- # Registra un producto del catalogo en un ambiente (o reactiva el registro desactivado).
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.
-- # Fuente: misma version que qrdi.java/Scripts_BD/actualizar_inventario.sql (mantener ambas iguales).

DROP PROCEDURE IF EXISTS INVENTORY_REGISTRAR;

DELIMITER $$

-- # Registra un producto del catalogo en un ambiente.
-- # Solo acepta ambientes activos y no permite repetir un producto activo en el mismo ambiente.
CREATE PROCEDURE INVENTORY_REGISTRAR(
    IN p_user_id SMALLINT UNSIGNED,
    IN p_ambiente_id SMALLINT UNSIGNED,
    IN p_product_id BIGINT UNSIGNED,
    IN p_quantity INT,
    IN p_product_description VARCHAR(1000),
    IN p_product_state ENUM('Buen estado', 'Mal estado')
)
BEGIN
    DECLARE v_inventory_id BIGINT UNSIGNED DEFAULT NULL;
    DECLARE v_activo BOOLEAN DEFAULT NULL;
    DECLARE v_pair_group VARCHAR(30) DEFAULT NULL;
    DECLARE v_cantidad_pareja INT DEFAULT NULL;

    IF NOT EXISTS (
        SELECT 1 FROM CLASSROOMS
        WHERE Classroom_ID = p_ambiente_id AND STATE = TRUE
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El ambiente no existe o esta inactivo.';
    END IF;

    SELECT Pair_Group INTO v_pair_group
    FROM PRODUCTS
    WHERE Product_ID = p_product_id;

    IF v_pair_group IS NOT NULL THEN
        SELECT I.Quantity INTO v_cantidad_pareja
        FROM INVENTORIES AS I
        INNER JOIN PRODUCTS AS P ON P.Product_ID = I.Product_ID
        WHERE I.Classroom_ID = p_ambiente_id
          AND I.Is_Active = TRUE
          AND P.Pair_Group = v_pair_group
          AND I.Product_ID <> p_product_id
        LIMIT 1;

        IF v_cantidad_pareja IS NOT NULL AND v_cantidad_pareja <> p_quantity THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Este producto debe tener la misma cantidad que su pareja en el ambiente.';
        END IF;
    END IF;

    SELECT Inventory_ID, Is_Active INTO v_inventory_id, v_activo
    FROM INVENTORIES
    WHERE Classroom_ID = p_ambiente_id
      AND Product_ID = p_product_id
    LIMIT 1;

    IF v_inventory_id IS NULL THEN
        INSERT INTO INVENTORIES (
            User_ID, Updated_By_User_ID, Classroom_ID, Product_ID,
            Quantity, Product_Description, Product_State
        )
        VALUES (
            p_user_id, NULL, p_ambiente_id, p_product_id,
            p_quantity, p_product_description, p_product_state
        );
    ELSEIF v_activo = FALSE THEN
        UPDATE INVENTORIES
        SET Is_Active = TRUE,
            Updated_By_User_ID = p_user_id,
            Quantity = p_quantity,
            Product_Description = p_product_description,
            Product_State = p_product_state
        WHERE Inventory_ID = v_inventory_id;
    ELSE
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Ese producto ya esta registrado en el ambiente.';
    END IF;
END $$

DELIMITER ;


-- #================================================================
-- # CONSULTA_TABLAS_DINAMICA
-- #================================================================

-- # Modulo: consultas | Procedimiento: CONSULTA_TABLAS_DINAMICA
-- # Busqueda dinamica por tabla/columna (lista blanca de tablas).
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS CONSULTA_TABLAS_DINAMICA;

DELIMITER $$

CREATE PROCEDURE CONSULTA_TABLAS_DINAMICA(
    IN p_tabla VARCHAR(64),
    IN p_columna VARCHAR(64),
    IN p_valor VARCHAR(255)
)
BEGIN
    DECLARE v_tabla_existe INT DEFAULT 0;
    DECLARE v_columna_existe INT DEFAULT 0;

    IF p_tabla IS NULL OR p_tabla NOT IN (
        'ROLES',
        'USERS',
        'USER_ROLES',
        'QRCODE',
        'CLASSROOMS',
        'PRODUCTS',
        'INVENTORIES',
        'REPORTS',
        'SUPPORT',
        'FREQUENT_QUESTION',
        'RECOVER_PASSWORD',
        'INSTRUCTOR_CLASSROOM_ASSIGNMENTS'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La tabla no existe o no esta permitida.';
    END IF;

    SELECT COUNT(*) INTO v_tabla_existe
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = p_tabla;

    IF v_tabla_existe = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La tabla no existe.';
    END IF;

    SELECT COUNT(*) INTO v_columna_existe
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = p_tabla
      AND COLUMN_NAME = p_columna
      AND NOT (
          (p_tabla = 'USERS' AND p_columna = 'User_Password')
          OR (p_tabla = 'RECOVER_PASSWORD'
              AND p_columna IN ('Recover_Code', 'Authorization_Token'))
      );

    IF v_columna_existe = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La columna no existe o no esta permitida.';
    END IF;

    SET @consulta_tablas_sql = CONCAT(
        'SELECT ',
        QUOTE(p_columna),
        ' AS Columna, CAST(`',
        REPLACE(p_columna, '`', '``'),
        '` AS CHAR) AS Valor FROM `',
        REPLACE(p_tabla, '`', '``'),
        '` WHERE CAST(`',
        REPLACE(p_columna, '`', '``'),
        '` AS CHAR) LIKE ? LIMIT 100'
    );
    SET @consulta_tablas_valor = CONCAT('%', p_valor, '%');

    PREPARE consulta_tablas_sentencia FROM @consulta_tablas_sql;
    EXECUTE consulta_tablas_sentencia USING @consulta_tablas_valor;
    DEALLOCATE PREPARE consulta_tablas_sentencia;
END $$

DELIMITER ;


-- #================================================================
-- # AMBIENTE_CONSULTAR_QR
-- #================================================================

-- # Modulo: ambientes | Procedimiento: AMBIENTE_CONSULTAR_QR
-- # Modal de escaneo del instructor.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS AMBIENTE_CONSULTAR_QR;

DELIMITER $$

-- # Busca el ambiente activo asociado al codigo QR leido con la camara.
-- # Parametro: p_qr -> valor del codigo QR escaneado.
-- # Devuelve una fila con los datos del ambiente y de su QR, o vacio si no existe o esta inactivo.
CREATE PROCEDURE AMBIENTE_CONSULTAR_QR(
    IN p_qr VARCHAR(500)
)
BEGIN

    SELECT C.Classroom_ID,
           C.Classroom_Number,
           C.Capacity_Number,
           C.State,
           C.Classroom_Obs,
           Q.qr_id,
           Q.qr,
           Q.qr_name
    FROM CLASSROOMS C

    -- # Une con QRCODE para buscar por el valor del codigo
    INNER JOIN QRCODE Q ON Q.qr_id = C.qr_id
    WHERE Q.qr = p_qr
      AND C.State = 1
    LIMIT 1;

END $$

DELIMITER ;


-- #================================================================
-- # AMBIENTE_TIENE_ASIGNACION
-- #================================================================

-- # Modulo: ambientes | Procedimiento: AMBIENTE_TIENE_ASIGNACION
-- # Validacion previa al escaneo del instructor.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS AMBIENTE_TIENE_ASIGNACION;

DELIMITER $$

-- # Cuenta los ambientes que el instructor tiene sin entregar.
-- # Parametro: p_user_id -> instructor de la sesion.
-- # Cuenta 'assigned' (en clase) y 'return_pending' (esperando visto bueno de recepcion):
-- # mientras recepcion no acepte la entrega, el instructor no puede escanear otro ambiente.
-- # Devuelve siempre una fila con la columna 'total'.
CREATE PROCEDURE AMBIENTE_TIENE_ASIGNACION(
    IN p_user_id SMALLINT UNSIGNED
)
BEGIN

    SELECT COUNT(*) AS total
    FROM INSTRUCTOR_CLASSROOM_ASSIGNMENTS
    WHERE User_ID = p_user_id
      AND Is_Active = TRUE
      AND Assignment_Status IN ('assigned', 'return_pending');

END $$

DELIMITER ;


-- #================================================================
-- # AMBIENTE_CONSULTAR_INVENTARIO
-- #================================================================

-- # Modulo: ambientes | Procedimiento: AMBIENTE_CONSULTAR_INVENTARIO
-- # Inventario que se muestra en la modal antes de confirmar la asignacion.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS AMBIENTE_CONSULTAR_INVENTARIO;

DELIMITER $$

-- # Lista los productos activos de un ambiente, ordenados por nombre.
-- # Parametro: p_classroom_id -> ambiente encontrado por AMBIENTE_CONSULTAR_QR.
CREATE PROCEDURE AMBIENTE_CONSULTAR_INVENTARIO(
    IN p_classroom_id SMALLINT UNSIGNED
)
BEGIN

    SELECT I.Inventory_ID,
           P.Product_Name,
           I.Quantity,
           I.Product_State
    FROM INVENTORIES I

    -- # El nombre del producto esta en el catalogo PRODUCTS; INVENTORIES solo guarda Product_ID
    INNER JOIN PRODUCTS P ON P.Product_ID = I.Product_ID
    WHERE I.Classroom_ID = p_classroom_id
      AND I.Is_Active = TRUE
    ORDER BY P.Product_Name ASC;

END $$

DELIMITER ;


-- #================================================================
-- # ASIGNACION_REGISTRAR
-- #================================================================

-- # Modulo: asignacion_ambientes | Procedimiento: ASIGNACION_REGISTRAR
-- # Paso 1 del flujo: el instructor escanea el QR y acepta el ambiente.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS ASIGNACION_REGISTRAR;

DELIMITER $$

-- # Registra la asignacion de un ambiente a un instructor.
-- # Parametros: p_user_id -> instructor de la sesion; p_qr -> codigo QR leido por la camara.
-- # Se usa el QR (y no el ID del ambiente) para que nadie pueda asignarse un ambiente
-- # sin haber escaneado su codigo.
-- # Devuelve una fila con 'resultado':
-- #   'asignado'               -> se registro la asignacion
-- #   'usuario_no_encontrado'  -> el usuario de la sesion no existe
-- #   'ambiente_no_disponible' -> el QR no corresponde a un ambiente activo
-- #   'ya_asignado'            -> el instructor ya tiene un ambiente sin entregar
-- #   'ambiente_ocupado'       -> otro instructor tiene ese ambiente sin entregar
CREATE PROCEDURE ASIGNACION_REGISTRAR(
    IN p_user_id SMALLINT UNSIGNED,
    IN p_qr VARCHAR(500)
)
BEGIN

    DECLARE v_user_id SMALLINT UNSIGNED DEFAULT NULL;
    DECLARE v_classroom_id SMALLINT UNSIGNED DEFAULT NULL;
    DECLARE v_asignaciones_instructor INT DEFAULT 0;
    DECLARE v_asignaciones_ambiente INT DEFAULT 0;
    DECLARE v_resultado VARCHAR(30);

    -- # Si un SELECT ... INTO no encuentra filas, la variable se queda en NULL en lugar de fallar
    DECLARE CONTINUE HANDLER FOR NOT FOUND BEGIN END;

    -- # Ante cualquier error SQL: deshace los cambios y reenvia el error a Java
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    -- # Bloquea al instructor (FOR UPDATE) para que dos clics seguidos no creen dos asignaciones
    SELECT User_ID INTO v_user_id
    FROM USERS
    WHERE User_ID = p_user_id
    FOR UPDATE;

    -- # Busca el ambiente activo que corresponde al QR y lo bloquea mientras dura la transaccion
    SELECT C.Classroom_ID INTO v_classroom_id
    FROM CLASSROOMS C
    INNER JOIN QRCODE Q ON Q.qr_id = C.qr_id
    WHERE Q.qr = p_qr
      AND C.STATE = TRUE
    LIMIT 1
    FOR UPDATE;

    -- # Cuenta las asignaciones sin entregar del instructor ('assigned' o 'return_pending')
    SELECT COUNT(*) INTO v_asignaciones_instructor
    FROM INSTRUCTOR_CLASSROOM_ASSIGNMENTS
    WHERE User_ID = p_user_id
      AND Is_Active = TRUE
      AND Assignment_Status IN ('assigned', 'return_pending');

    -- # Cuenta las asignaciones sin entregar del ambiente (de cualquier instructor)
    SELECT COUNT(*) INTO v_asignaciones_ambiente
    FROM INSTRUCTOR_CLASSROOM_ASSIGNMENTS
    WHERE Classroom_ID = v_classroom_id
      AND Is_Active = TRUE
      AND Assignment_Status IN ('assigned', 'return_pending');

    -- # Revisa las condiciones en orden y solo inserta si todas se cumplen
    IF v_user_id IS NULL THEN
        SET v_resultado = 'usuario_no_encontrado';

    ELSEIF v_classroom_id IS NULL THEN
        SET v_resultado = 'ambiente_no_disponible';

    ELSEIF v_asignaciones_instructor > 0 THEN
        SET v_resultado = 'ya_asignado';

    ELSEIF v_asignaciones_ambiente > 0 THEN
        SET v_resultado = 'ambiente_ocupado';

    ELSE
        -- # Cada asignacion es una fila nueva; Created_At guarda la hora de inicio
        INSERT INTO INSTRUCTOR_CLASSROOM_ASSIGNMENTS (User_ID, Classroom_ID, Is_Active, Assignment_Status)
        VALUES (p_user_id, v_classroom_id, TRUE, 'assigned');

        SET v_resultado = 'asignado';
    END IF;

    COMMIT;

    SELECT v_resultado AS resultado;

END $$

DELIMITER ;


-- #================================================================
-- # ASIGNACION_CONSULTAR_ACTIVA
-- #================================================================

-- # Modulo: asignacion_ambientes | Procedimiento: ASIGNACION_CONSULTAR_ACTIVA
-- # Pestana "Mi ambiente" del instructor.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS ASIGNACION_CONSULTAR_ACTIVA;

DELIMITER $$

-- # Consulta el ambiente que el instructor tiene sin entregar.
-- # Parametro: p_user_id -> instructor de la sesion.
-- # Devuelve una fila con los datos de la asignacion y del ambiente, o vacio si no tiene ninguno.
-- # Assignment_Status puede ser 'assigned' (en clase) o 'return_pending' (esperando visto bueno).
-- # Las fechas se devuelven ya formateadas para mostrarlas tal cual en la vista.
CREATE PROCEDURE ASIGNACION_CONSULTAR_ACTIVA(
    IN p_user_id SMALLINT UNSIGNED
)
BEGIN

    SELECT A.Assignment_ID,
           A.Assignment_Status,
           DATE_FORMAT(A.Created_At, '%Y-%m-%d %H:%i') AS Assigned_At,
           DATE_FORMAT(A.Return_Requested_At, '%Y-%m-%d %H:%i') AS Return_Requested_At,
           A.Return_Observation,
           C.Classroom_ID,
           C.Classroom_Number,
           C.Capacity_Number,
           C.Classroom_Obs
    FROM INSTRUCTOR_CLASSROOM_ASSIGNMENTS A

    -- # Une con CLASSROOMS para mostrar el numero y la capacidad del ambiente
    INNER JOIN CLASSROOMS C ON C.Classroom_ID = A.Classroom_ID
    WHERE A.User_ID = p_user_id
      AND A.Is_Active = TRUE
      AND A.Assignment_Status IN ('assigned', 'return_pending')

    -- # Por seguridad toma solo la mas reciente
    ORDER BY A.Assignment_ID DESC
    LIMIT 1;

END $$

DELIMITER ;


-- #================================================================
-- # ASIGNACION_TERMINAR
-- #================================================================

-- # Modulo: asignacion_ambientes | Procedimiento: ASIGNACION_TERMINAR
-- # Paso 2 del flujo: el instructor termina la clase y entrega el ambiente.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS ASIGNACION_TERMINAR;

DELIMITER $$

-- # Marca la asignacion en clase del instructor como 'return_pending' (esperando visto bueno).
-- # Parametros: p_user_id -> instructor de la sesion;
-- # p_observacion -> nota corta para recepcion (puede ser NULL).
-- # El ambiente sigue ocupado hasta que recepcion de el visto bueno (ASIGNACION_ACEPTAR_ENTREGA).
-- # Devuelve una fila con 'resultado': 1 = entrega registrada, 0 = no tenia un ambiente en clase.
CREATE PROCEDURE ASIGNACION_TERMINAR(
    IN p_user_id SMALLINT UNSIGNED,
    IN p_observacion VARCHAR(500)
)
BEGIN

    -- # Solo cambia la asignacion que esta en clase; si ya estaba entregada no hace nada
    UPDATE INSTRUCTOR_CLASSROOM_ASSIGNMENTS
    SET Assignment_Status = 'return_pending',
        Return_Requested_At = NOW(),
        Return_Observation = p_observacion
    WHERE User_ID = p_user_id
      AND Is_Active = TRUE
      AND Assignment_Status = 'assigned';

    -- # ROW_COUNT() devuelve cuantas filas cambio el UPDATE anterior (1 o 0)
    SELECT ROW_COUNT() AS resultado;

END $$

DELIMITER ;


-- #================================================================
-- # ASIGNACION_LISTAR
-- #================================================================

-- # Modulo: asignacion_ambientes | Procedimiento: ASIGNACION_LISTAR
-- # Vista "Ambientes asignados" de recepcion.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS ASIGNACION_LISTAR;

DELIMITER $$

-- # Lista los ambientes que estan sin entregar: en clase ('assigned') y
-- # esperando visto bueno ('return_pending').
-- # Sin parametros. Primero aparecen las entregas pendientes, luego las mas antiguas.
-- # Las fechas se devuelven ya formateadas para mostrarlas tal cual en la vista.
CREATE PROCEDURE ASIGNACION_LISTAR()
BEGIN

    SELECT A.Assignment_ID,
           A.Assignment_Status,
           DATE_FORMAT(A.Created_At, '%Y-%m-%d %H:%i') AS Assigned_At,
           DATE_FORMAT(A.Return_Requested_At, '%Y-%m-%d %H:%i') AS Return_Requested_At,
           A.Return_Observation,
           C.Classroom_Number,
           U.User_Name
    FROM INSTRUCTOR_CLASSROOM_ASSIGNMENTS A

    -- # Une con CLASSROOMS para el numero del ambiente y con USERS para el nombre del instructor
    INNER JOIN CLASSROOMS C ON C.Classroom_ID = A.Classroom_ID
    INNER JOIN USERS U ON U.User_ID = A.User_ID
    WHERE A.Is_Active = TRUE
      AND A.Assignment_Status IN ('assigned', 'return_pending')

    -- # (Assignment_Status = 'return_pending') vale 1 o 0; DESC deja las entregas pendientes arriba
    ORDER BY (A.Assignment_Status = 'return_pending') DESC,
             A.Assignment_ID ASC;

END $$

DELIMITER ;


-- #================================================================
-- # ASIGNACION_LISTAR_ACEPTADAS
-- #================================================================

-- # Modulo: asignacion_ambientes | Procedimiento: ASIGNACION_LISTAR_ACEPTADAS
-- # Vista "Ambientes asignados" de recepcion: historial de entregas aceptadas.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS ASIGNACION_LISTAR_ACEPTADAS;

DELIMITER $$

-- # Lista las asignaciones que recepcion ya acepto ('completed').
-- # Parametros (NULL = sin filtro): p_classroom_number -> numero exacto del ambiente;
-- # p_instructor -> parte del nombre del instructor (coincidencia parcial con LIKE).
-- # Primero aparecen las aceptadas mas recientes. Las fechas se devuelven ya formateadas.
CREATE PROCEDURE ASIGNACION_LISTAR_ACEPTADAS(
    IN p_classroom_number INT,
    IN p_instructor VARCHAR(255)
)
BEGIN

    SELECT A.Assignment_ID,
           DATE_FORMAT(A.Created_At, '%Y-%m-%d %H:%i') AS Assigned_At,
           DATE_FORMAT(A.Return_Requested_At, '%Y-%m-%d %H:%i') AS Return_Requested_At,
           DATE_FORMAT(A.Completed_At, '%Y-%m-%d %H:%i') AS Completed_At,
           A.Return_Observation,
           C.Classroom_Number,
           U.User_Name AS Instructor_Name,
           R.User_Name AS Received_By_Name
    FROM INSTRUCTOR_CLASSROOM_ASSIGNMENTS A

    -- # Une con CLASSROOMS para el numero del ambiente y con USERS para el nombre del instructor
    INNER JOIN CLASSROOMS C ON C.Classroom_ID = A.Classroom_ID
    INNER JOIN USERS U ON U.User_ID = A.User_ID

    -- # LEFT JOIN: si el usuario de recepcion se elimino, Received_By_User_ID queda en NULL
    LEFT JOIN USERS R ON R.User_ID = A.Received_By_User_ID
    WHERE A.Assignment_Status = 'completed'
      AND (p_classroom_number IS NULL OR C.Classroom_Number = p_classroom_number)
      AND (p_instructor IS NULL OR U.User_Name LIKE CONCAT('%', p_instructor, '%'))
    ORDER BY A.Completed_At DESC,
             A.Assignment_ID DESC;

END $$

DELIMITER ;


-- #================================================================
-- # ASIGNACION_ACEPTAR_ENTREGA
-- #================================================================

-- # Modulo: asignacion_ambientes | Procedimiento: ASIGNACION_ACEPTAR_ENTREGA
-- # Paso 3 del flujo: recepcion da el visto bueno a la entrega del ambiente.
-- # Ejecutar sobre la base seleccionada. Se puede re-ejecutar: elimina y recrea el procedimiento.

DROP PROCEDURE IF EXISTS ASIGNACION_ACEPTAR_ENTREGA;

DELIMITER $$

-- # Cierra la asignacion: pasa a 'completed', se desactiva y guarda quien dio el visto bueno.
-- # Desde este momento el ambiente queda libre y el instructor puede escanear otro.
-- # Parametros: p_assignment_id -> asignacion a cerrar;
-- # p_recepcion_user_id -> usuario de recepcion que da el visto bueno.
-- # Devuelve una fila con 'resultado': 1 = entrega aceptada,
-- # 0 = la asignacion no existe o el instructor aun no ha terminado la clase.
CREATE PROCEDURE ASIGNACION_ACEPTAR_ENTREGA(
    IN p_assignment_id INT UNSIGNED,
    IN p_recepcion_user_id SMALLINT UNSIGNED
)
BEGIN

    -- # Solo se aceptan entregas que el instructor ya envio ('return_pending')
    UPDATE INSTRUCTOR_CLASSROOM_ASSIGNMENTS
    SET Assignment_Status = 'completed',
        Is_Active = FALSE,
        Completed_At = NOW(),
        Received_By_User_ID = p_recepcion_user_id
    WHERE Assignment_ID = p_assignment_id
      AND Is_Active = TRUE
      AND Assignment_Status = 'return_pending';

    -- # ROW_COUNT() devuelve cuantas filas cambio el UPDATE anterior (1 o 0)
    SELECT ROW_COUNT() AS resultado;

END $$

DELIMITER ;


