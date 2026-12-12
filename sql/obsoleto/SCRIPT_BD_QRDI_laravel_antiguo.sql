CREATE DATABASE qrdi;

USE qrdi;

CREATE TABLE ROLES (
    Rol_ID SMALLINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    Rol_name ENUM(
        'Administrador',
        'Coordinación Admin',
        'Coordinador',
        'Recepción',
        'Instructor'
    ) NOT NULL
);

CREATE TABLE USERS (
    User_ID SMALLINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    User_Name VARCHAR(200) NOT NULL,
    ID_Number VARCHAR(10) NOT NULL UNIQUE,
    Phone_Number VARCHAR(10) NOT NULL,
    User_Password VARCHAR(255) NOT NULL,
    Email_Address VARCHAR(100) UNIQUE NOT NULL,
    User_Address VARCHAR(100),
    Profession VARCHAR(200),
    User_Estate BOOLEAN NOT NULL DEFAULT 1,
    Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    Updated_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

# Tabla puente para permitir que un usuario tenga varios roles ------------------------------------------------------------
CREATE TABLE USER_ROLES (
    User_ID SMALLINT UNSIGNED NOT NULL,
    Rol_ID SMALLINT UNSIGNED NOT NULL,

    PRIMARY KEY (User_ID, Rol_ID),

    FOREIGN KEY (User_ID)
        REFERENCES USERS(User_ID)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    FOREIGN KEY (Rol_ID)
        REFERENCES ROLES(Rol_ID)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

# Primer usuario tipo Administrador ----------------------------------------------------------------------------------------
insert into USERS(User_Name, ID_Number, Phone_Number, User_Password, Email_Address, User_Address, Profession, User_Estate) values("Administrador1", 12345678, 311111111, "@Bryan2076", "admin@gmail.com", "Bogotá", "Administrador", "A");
insert into USER_ROLES(User_ID, Rol_ID) values (LAST_INSERT_ID(), 1);


CREATE TABLE QRCODE (
    qr_id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    qr VARCHAR(500),
    qr_name VARCHAR(100)
);

CREATE TABLE CLASSROOMS (

    Classroom_ID SMALLINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    STATE BOOLEAN NOT NULL DEFAULT TRUE,
    Classroom_Number INT NOT NULL UNIQUE, 
    Capacity_Number INT NOT NULL,
    qr_id INT UNSIGNED NOT NULL,
    Classroom_Obs VARCHAR(2000) NULL,
    
    FOREIGN KEY (qr_id) REFERENCES QRCODE(qr_id)
);

CREATE TABLE PRODUCTS (
    Product_ID BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    Product_Name VARCHAR(30) NOT NULL,
    Product_Type VARCHAR(30) NOT NULL,
    Product_Description VARCHAR(80),
    Product_State ENUM('Buen estado', 'Mal estado') NOT NULL
);

CREATE TABLE INVENTORIES (
    Inventory_ID BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    User_ID SMALLINT UNSIGNED NOT NULL,
    Classroom_ID SMALLINT UNSIGNED NOT NULL,
    Product_ID BIGINT UNSIGNED NOT NULL,
    Quantity INT NOT NULL,

    FOREIGN KEY (User_ID) REFERENCES USERS(User_ID),
    FOREIGN KEY (Classroom_ID) REFERENCES CLASSROOMS(Classroom_ID),
    FOREIGN KEY (Product_ID) REFERENCES PRODUCTS(Product_ID)
);

CREATE TABLE REPORTS (
    Report_ID INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    Classroom_ID SMALLINT UNSIGNED NOT NULL,
    User_ID SMALLINT UNSIGNED NOT NULL,
    Report_Type VARCHAR(30) NOT NULL,
    Report_Date DATETIME DEFAULT CURRENT_TIMESTAMP,
    Report_Detail VARCHAR(500),
    User_Sign VARCHAR(255),

    FOREIGN KEY (Classroom_ID) REFERENCES CLASSROOMS(Classroom_ID),
    FOREIGN KEY (User_ID) REFERENCES USERS(User_ID)
); 

CREATE TABLE SUPPORT (
    Support_ID SMALLINT PRIMARY KEY AUTO_INCREMENT,
    User_ID SMALLINT UNSIGNED, 
    User_Name VARCHAR(200) NOT NULL,
    User_Phone VARCHAR(100),
    User_Email VARCHAR(255) NOT NULL,
    User_Report VARCHAR(2000) NOT NULL,
    solution VARCHAR(2000) NULL,
    ESTATE BOOLEAN NOT NULL DEFAULT TRUE,
    Support_Status VARCHAR(100) NOT NULL,
    Resolved_By VARCHAR(200) NULL,
    Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    Resolved_At TIMESTAMP NULL DEFAULT NULL, 

    FOREIGN KEY(User_ID) REFERENCES Users(User_ID)
);



CREATE TABLE FREQUENT_QUESTION(

	Question_ID SMALLINT PRIMARY KEY AUTO_INCREMENT
    
);

# Procedimientos almacenados ----------------------------------------------------------------------------------------
# Validacion de usuarios


/*