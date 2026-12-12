<?php
/**
 * Base de datos SIMULADA para el análisis (el equipo no tiene MySQL).
 *
 * Uso (desde qrdi.php, después de `php artisan migrate`):
 *   php ../DOCUMENTACION/Analisis_VSCode/simulacion_bd/crear_bd_simulada.php database/qrdi_simulada.sqlite
 *
 * - Las migraciones de Laravel crean ROLES, USERS, USER_ROLES, SUPPORT y sessions.
 * - Este script crea en SQLite las tablas del esquema MySQL (sql/01_esquema/02_tablas.sql)
 *   que Laravel consulta directamente y que no tienen migración: QRCODE, CLASSROOMS, PRODUCTS.
 * - Todos los datos son FICTICIOS.
 * - Limitación: SQLite no soporta procedimientos almacenados (CALL PRODUCTS_CONSULTAR,
 *   CALL INVENTORY_REGISTRAR), por eso /ambientes e /inventario/registrar no funcionan aquí.
 */
$ruta = $argv[1] ?? 'database/qrdi_simulada.sqlite';
$pdo = new PDO('sqlite:' . $ruta, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

$pdo->exec("CREATE TABLE IF NOT EXISTS QRCODE (qr_id INTEGER PRIMARY KEY AUTOINCREMENT, qr VARCHAR(500), qr_name VARCHAR(100))");
$pdo->exec("CREATE TABLE IF NOT EXISTS CLASSROOMS (
    Classroom_ID INTEGER PRIMARY KEY AUTOINCREMENT, STATE BOOLEAN NOT NULL DEFAULT 1,
    Classroom_Number INT NOT NULL UNIQUE, Capacity_Number INT NOT NULL,
    qr_id INT NOT NULL REFERENCES QRCODE(qr_id), Classroom_Obs VARCHAR(2000),
    Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP, Updated_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
$pdo->exec("CREATE TABLE IF NOT EXISTS PRODUCTS (
    Product_ID INTEGER PRIMARY KEY AUTOINCREMENT, Product_Name VARCHAR(100) NOT NULL,
    Product_Type VARCHAR(100), Product_Description VARCHAR(500), Pair_Group VARCHAR(50))");

$pdo->exec("DELETE FROM USER_ROLES; DELETE FROM SUPPORT; DELETE FROM USERS; DELETE FROM ROLES; DELETE FROM CLASSROOMS; DELETE FROM QRCODE; DELETE FROM PRODUCTS;");

$roles = [1 => 'Administrador', 2 => 'Coordinación Admin', 3 => 'Coordinador', 4 => 'Recepción', 5 => 'Instructor'];
$st = $pdo->prepare("INSERT INTO ROLES (Rol_ID, Rol_name) VALUES (?, ?)");
foreach ($roles as $id => $nombre) { $st->execute([$id, $nombre]); }

$usuarios = [
    [1, 'Usuario Admin Demo', '1000000001', '3000000001', 'admin.demo@ejemplo.test', 1],
    [2, 'Usuario Coordinacion Demo', '1000000002', '3000000002', 'coord.demo@ejemplo.test', 2],
    [3, 'Usuario Recepcion Demo', '1000000003', '3000000003', 'recepcion.demo@ejemplo.test', 4],
    [4, 'Usuario Instructor Demo', '1000000004', '3000000004', 'instructor.demo@ejemplo.test', 5],
];
$st = $pdo->prepare("INSERT INTO USERS (User_ID, User_Name, ID_Number, Phone_Number, User_Password, Email_Address, User_Address, Profession, User_Estate)
                     VALUES (?, ?, ?, ?, ?, ?, 'Direccion ficticia', 'Profesion ficticia', 1)");
$sr = $pdo->prepare("INSERT INTO USER_ROLES (User_ID, Rol_ID) VALUES (?, ?)");
foreach ($usuarios as [$id, $nombre, $cedula, $cel, $correo, $rol]) {
    $st->execute([$id, $nombre, $cedula, $cel, password_hash('Demo#' . bin2hex(random_bytes(4)), PASSWORD_BCRYPT), $correo]);
    $sr->execute([$id, $rol]);
}

foreach ([101 => 30, 102 => 25, 203 => 20] as $numero => $capacidad) {
    $pdo->prepare("INSERT INTO QRCODE (qr, qr_name) VALUES (?, ?)")
        ->execute(["QRDI|AMBIENTE|$numero|demo-" . bin2hex(random_bytes(6)), "Ambiente $numero"]);
    $pdo->prepare("INSERT INTO CLASSROOMS (Classroom_Number, Capacity_Number, qr_id, Classroom_Obs) VALUES (?, ?, ?, 'Dato simulado')")
        ->execute([$numero, $capacidad, $pdo->lastInsertId()]);
}

$st = $pdo->prepare("INSERT INTO PRODUCTS (Product_Name, Product_Type, Pair_Group) VALUES (?, ?, ?)");
foreach ([['Monitor', 'Computo', 'PC1'], ['CPU', 'Computo', 'PC1'], ['Silla', 'Mobiliario', null], ['Mesa', 'Mobiliario', null]] as $p) { $st->execute($p); }

$pdo->exec("INSERT INTO SUPPORT (User_ID, User_Name, User_Phone, User_Email, User_Report, Support_Status, ESTATE)
            VALUES (4, 'Usuario Instructor Demo', '3000000004', 'instructor.demo@ejemplo.test', 'El video beam del ambiente 101 no enciende (dato simulado)', 'Pendiente', 1)");

foreach (['ROLES', 'USERS', 'USER_ROLES', 'QRCODE', 'CLASSROOMS', 'PRODUCTS', 'SUPPORT'] as $t) {
    echo str_pad($t, 12) . ' => ' . $pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn() . " filas\n";
}
