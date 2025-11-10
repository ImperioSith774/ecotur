<?php
session_start();
require_once '../conexion.php';

function redirigir_con_error($mensaje) {
    $_SESSION['error_registro_turista'] = $mensaje;
    header("Location: ../auth_turista.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir_con_error("Acceso denegado.");
}

// 1. Recibir datos
$nombre_completo = trim($_POST['nombre_completo']);
$email = trim($_POST['email']);
$contrasena = $_POST['contrasena'];

// 2. Validar
if (empty($nombre_completo) || empty($email) || empty($contrasena)) {
    redirigir_con_error("Todos los campos son obligatorios.");
}
if (strlen($contrasena) < 8) {
    redirigir_con_error("La contraseña debe tener al menos 8 caracteres.");
}

// 3. Hashear contraseña
$hash_contrasena = password_hash($contrasena, PASSWORD_DEFAULT);
$rol = "Turista"; // Rol por defecto

try {
    // 4. Insertar en 'Usuarios'
    $stmt = $conn->prepare("INSERT INTO Usuarios (nombre_completo, email, hash_password, rol) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $nombre_completo, $email, $hash_contrasena, $rol);
    $stmt->execute();
    $stmt->close();
    
    $_SESSION['exito_registro_turista'] = "¡Registro exitoso! Ya puedes iniciar sesión.";
    header("Location: ../auth_turista.php");
    exit;

} catch (mysqli_sql_exception $e) {
    if ($e->getCode() == 1062) { // Email duplicado
        redirigir_con_error("El correo electrónico '$email' ya está registrado.");
    } else {
        redirigir_con_error("Error de base de datos: " . $e->getMessage());
    }
}
$conn->close();
?>