<?php
// Configuración de la conexión a la base de datos "choco_ecotur"
$servername = "localhost";
$username = "root"; // Usuario por defecto de XAMPP/WAMP
$password = "";     // Contraseña por defecto de XAMPP/WAMP
$dbname = "choco_ecotur"; // El nombre de nuestra base de datos

// Crear conexión usando MySQLi (Orientado a Objetos)
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    // Detener la ejecución y mostrar el error
    die("Error de conexión a la base de datos: " . $conn->connect_error);
}

// Establecer el charset a UTF-8 para soportar tildes y ñ
if (!$conn->set_charset("utf8mb4")) {
    printf("Error cargando el charset utf8mb4: %s\n", $conn->error);
}

// Reportar errores de MySQLi como excepciones
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

?>