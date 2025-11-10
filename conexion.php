<?php

$servername = "localhost";
$username = "root"; 
$password = "";     
$dbname = "choco_ecotur"; 

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Error de conexión a la base de datos: " . $conn->connect_error);
}

if (!$conn->set_charset("utf8mb4")) {
    printf("Error cargando el charset utf8mb4: %s\n", $conn->error);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

?>