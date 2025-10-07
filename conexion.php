<?php
// conexion.php
$servidor = "localhost"; // O "127.0.0.1"
$usuario_db = "root";    // Usuario por defecto de MySQL en XAMPP
$password_db = "";       // Contraseña por defecto de MySQL en XAMPP (vacía)
$nombre_db = "maxi"; // El nombre de tu base de datos

// Crear conexión
$conexion = new mysqli($servidor, $usuario_db, $password_db, $nombre_db);

// Verificar conexión
if ($conexion->connect_error) {
    die("Conexión fallida: " . $conexion->connect_error . "<br>Asegúrate de que MySQL está corriendo y la base de datos '$nombre_db' existe.");
}

// Establecer el juego de caracteres a UTF-8 (muy importante)
if (!$conexion->set_charset("utf8mb4")) {
    // printf("Error cargando el conjunto de caracteres utf8mb4: %s\n", $conexion->error);
    // Considera manejar este error de forma más robusta.
}

// echo "¡Conexión a la base de datos exitosa!"; // Puedes descomentar esto para probar la conexión inicialmente
// No cierres la conexión aquí si la vas a usar en el resto de tu script.
?>