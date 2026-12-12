-- # Script de creacion de la base qrdi (esquema + datos iniciales).
-- # Generado a partir de sql/01_esquema/ (01_base_datos, 02_tablas, 03_datos_iniciales).
-- # Base nueva: ejecutar primero este archivo y luego storedProcedure.sql.
-- # Se puede re-ejecutar: usa IF NOT EXISTS e INSERT IGNORE (no modifica tablas existentes).

-- # Crea la base de datos si no existe. No elimina bases ni datos existentes.
CREATE DATABASE IF NOT EXISTS qrdi;

USE qrdi;


-- # Tablas de la base qrdi, ordenadas por jerarquia de llaves foraneas:
-- # cada tabla solo referencia tablas creadas en un nivel anterior.
-- # Ejecutar sobre la base seleccionada. IF NOT EXISTS evita errores si ya existen,
-- # pero NO modifica tablas existentes: para eso usar 03_migraciones/.
--
-- #   Nivel 0 (sin dependencias): ROLES, USERS, QRCODE, FREQUENT_QUESTION (PRODUCTS va antes de INVENTORIES)
-- #   Nivel 1 (dependen de nivel 0): USER_ROLES, CLASSROOMS, SUPPORT, RECOVER_PASSWORD
-- #   Nivel 2 (dependen de CLASSROOMS): INSTRUCTOR_CLASSROOM_ASSIGNMENTS, INVENTORIES (+ PRODUCTS), REPORTS


-- #================================================================
-- # NIVEL 0
-- #================================================================

-- # Roles disponibles
CREATE TABLE IF NOT EXISTS ROLES (
    Rol_ID SMALLINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    Rol_name ENUM(
        'Administrador',
        'Coordinación Admin',
        'Coordinador',
        'Recepción',
        'Instructor'
    ) NOT NULL
);

-- # Usuarios
CREATE TABLE IF NOT EXISTS USERS (
    User_ID SMALLINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    User_Name VARCHAR(200) NOT NULL,
    ID_Number VARCHAR(10) NOT NULL UNIQUE,
    Phone_Number VARCHAR(10) NOT NULL,
    User_Password VARCHAR(255) NOT NULL,
    Email_Address VARCHAR(100) NOT NULL UNIQUE,
    User_Address VARCHAR(100),
    Profession VARCHAR(200),
    User_Estate BOOLEAN NOT NULL DEFAULT TRUE,
    Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    Updated_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- # Codigos QR de los ambientes
CREATE TABLE IF NOT EXISTS QRCODE (
    qr_id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    qr VARCHAR(500),
    qr_name VARCHAR(100)
);

-- # Preguntas frecuentes
CREATE TABLE IF NOT EXISTS FREQUENT_QUESTION (
    Question_ID SMALLINT PRIMARY KEY AUTO_INCREMENT
);


-- #================================================================
-- # NIVEL 1
-- #================================================================

-- # Relacion muchos-a-muchos entre usuarios y roles  (USERS, ROLES)
CREATE TABLE IF NOT EXISTS USER_ROLES (
    User_ID SMALLINT UNSIGNED NOT NULL,
    Rol_ID SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (User_ID, Rol_ID),
    FOREIGN KEY (User_ID) REFERENCES USERS(User_ID)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (Rol_ID) REFERENCES ROLES(Rol_ID)
        ON DELETE CASCADE ON UPDATE CASCADE
);

-- # Ambientes / salones  (QRCODE)
CREATE TABLE IF NOT EXISTS CLASSROOMS (
    Classroom_ID SMALLINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    STATE BOOLEAN NOT NULL DEFAULT TRUE,
    Classroom_Number INT NOT NULL UNIQUE,
    Capacity_Number INT NOT NULL,
    qr_id INT UNSIGNED NOT NULL,
    Classroom_Obs VARCHAR(2000),
    Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    Updated_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (qr_id) REFERENCES QRCODE(qr_id)
);

-- # Solicitudes de soporte  (USERS)
CREATE TABLE IF NOT EXISTS SUPPORT (
    Support_ID SMALLINT PRIMARY KEY AUTO_INCREMENT,
    User_ID SMALLINT UNSIGNED,
    User_Name VARCHAR(200) NOT NULL,
    User_Phone VARCHAR(100),
    User_Email VARCHAR(255) NOT NULL,
    User_Report VARCHAR(2000) NOT NULL,
    solution VARCHAR(2000),
    ESTATE BOOLEAN NOT NULL DEFAULT TRUE,
    Support_Status VARCHAR(100) NOT NULL,
    Resolved_By VARCHAR(200),
    Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    Resolved_At TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (User_ID) REFERENCES USERS(User_ID)
);

-- # Recuperacion de contrasenas  (USERS)
CREATE TABLE IF NOT EXISTS RECOVER_PASSWORD (
    Recover_ID INT AUTO_INCREMENT PRIMARY KEY,
    User_ID SMALLINT UNSIGNED NOT NULL,
    Recover_Code VARCHAR(255) NOT NULL,
    Authorization_Token VARCHAR(255) NULL,
    Intentos INT NOT NULL DEFAULT 0,
    Estate VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
    Expire_Date DATETIME NOT NULL,
    Created_At DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (User_ID) REFERENCES USERS(User_ID)
);


-- #================================================================
-- # NIVEL 2
-- #================================================================

-- # Asignacion de ambientes a instructores  (USERS, CLASSROOMS)
-- # Cada vez que un instructor toma un ambiente se crea una fila nueva (historial).
-- # Estados (Assignment_Status):
-- #   assigned       -> el instructor esta usando el ambiente (en clase)
-- #   return_pending -> el instructor termino y espera el visto bueno de recepcion
-- #   completed      -> recepcion dio el visto bueno; Is_Active pasa a FALSE y el ambiente queda libre
-- #   pending        -> valor antiguo, se conserva por compatibilidad
CREATE TABLE IF NOT EXISTS INSTRUCTOR_CLASSROOM_ASSIGNMENTS (
    Assignment_ID INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    User_ID SMALLINT UNSIGNED NOT NULL,
    Classroom_ID SMALLINT UNSIGNED NOT NULL,
    Is_Active BOOLEAN NOT NULL DEFAULT TRUE,
    Assignment_Status ENUM('pending', 'assigned', 'return_pending', 'completed') DEFAULT 'pending',
    -- # Fecha en que el instructor termino la clase y su observacion para recepcion.
    Return_Requested_At DATETIME NULL,
    Return_Observation VARCHAR(500) NULL,
    -- # Fecha en que recepcion dio el visto bueno y quien lo dio.
    Completed_At DATETIME NULL,
    Received_By_User_ID SMALLINT UNSIGNED NULL,
    Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    Updated_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (User_ID) REFERENCES USERS(User_ID)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (Classroom_ID) REFERENCES CLASSROOMS(Classroom_ID)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (Received_By_User_ID) REFERENCES USERS(User_ID)
        ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_user_active (User_ID, Is_Active),
    INDEX idx_classroom_active (Classroom_ID, Is_Active),
    INDEX idx_user_assigned (User_ID, Assignment_Status)
);

-- # Catalogo de productos (nivel 0: no depende de otras tablas)
CREATE TABLE IF NOT EXISTS PRODUCTS (
    Product_ID BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    Product_Name VARCHAR(50) NOT NULL UNIQUE,
    Product_Type VARCHAR(30) NOT NULL,
    Product_Description VARCHAR(80),
    Pair_Group VARCHAR(30) NULL
);

-- # INSERT IGNORE: Product_Name es UNIQUE, asi que re-ejecutarlo no duplica productos.
INSERT IGNORE INTO PRODUCTS (Product_Name, Product_Type, Pair_Group) VALUES
    ('Televisor', 'Tecnología', NULL),
    ('Computador', 'Tecnología', NULL),
    ('Teclado', 'Tecnología', NULL),
    ('Mouse', 'Tecnología', NULL),
    ('Portátil', 'Tecnología', 'PORTATIL'),
    ('Cargador de portátil', 'Tecnología', 'PORTATIL'),
    ('Impresora', 'Tecnología', NULL),
    ('Videobeam', 'Tecnología', NULL),
    ('Silla', 'Mobiliario', NULL),
    ('Mesa', 'Mobiliario', NULL),
    ('Locker', 'Mobiliario', NULL);

-- # Inventario por ambiente  (USERS x2, CLASSROOMS, PRODUCTS)
CREATE TABLE IF NOT EXISTS INVENTORIES (
    Inventory_ID BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    User_ID SMALLINT UNSIGNED NOT NULL,
    Updated_By_User_ID SMALLINT UNSIGNED NULL,
    Classroom_ID SMALLINT UNSIGNED NOT NULL,
    Product_ID BIGINT UNSIGNED NOT NULL,
    Quantity INT NOT NULL,
    Product_Description VARCHAR(1000),
    Product_State ENUM('Buen estado', 'Mal estado') NOT NULL,
    Is_Active BOOLEAN NOT NULL DEFAULT TRUE,
    Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    Updated_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    -- # Un producto aparece una sola vez por ambiente; si se elimina (soft delete) y se vuelve a registrar, se reactiva el mismo registro.
    UNIQUE KEY uq_inventory_classroom_product (Classroom_ID, Product_ID),
    FOREIGN KEY (User_ID) REFERENCES USERS(User_ID),
    FOREIGN KEY (Updated_By_User_ID) REFERENCES USERS(User_ID)
        ON DELETE SET NULL ON UPDATE CASCADE,
    FOREIGN KEY (Classroom_ID) REFERENCES CLASSROOMS(Classroom_ID),
    FOREIGN KEY (Product_ID) REFERENCES PRODUCTS(Product_ID)
);

-- # Reportes  (CLASSROOMS, USERS)
CREATE TABLE IF NOT EXISTS REPORTS (
    Report_ID INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    Classroom_ID SMALLINT UNSIGNED NOT NULL,
    User_ID SMALLINT UNSIGNED NOT NULL,
    Report_Type VARCHAR(30) NOT NULL,
    Report_Date DATETIME DEFAULT CURRENT_TIMESTAMP,
    Report_Detail VARCHAR(500),
    User_Sign VARCHAR(255),
    Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    Updated_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (Classroom_ID) REFERENCES CLASSROOMS(Classroom_ID),
    FOREIGN KEY (User_ID) REFERENCES USERS(User_ID)
);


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


