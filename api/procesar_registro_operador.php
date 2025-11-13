<?php
session_start();
require_once '../conexion.php';
require_once '../components/query.php';

require_once 'audit_helper.php';
$auditoria = new AuditoriaHelper();
$auditoria->clear_vars();
$auditoria->config_audit();

// Función para redirigir con error
function redirigir_con_error($mensaje) {
    $_SESSION['error_registro'] = $mensaje; // <-- Guarda en 'error_registro'
    header("Location: ../auth_operador.php"); // <-- Redirige a auth_operador.php
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir_con_error("Acceso denegado.");
}

// (Validaciones...)
$nombre_completo = trim($_POST['nombre_completo']);
$email = trim($_POST['email']);
$contrasena = $_POST['contrasena'];
$municipio = trim($_POST['municipio']);
$telefono_contacto = trim($_POST['telefono_contacto']);

if (empty($nombre_completo) || empty($email) || empty($contrasena) || empty($municipio) || empty($telefono_contacto)) {
    redirigir_con_error("Todos los campos son obligatorios.");
}
if (strlen($contrasena) < 8) {
    redirigir_con_error("La contraseña debe tener al menos 8 caracteres.");
}
if (!preg_match('/^[0-9]{10}$/', $telefono_contacto)) {
    redirigir_con_error("El teléfono debe tener 10 dígitos numéricos.");
}

$hash_contrasena = password_hash($contrasena, PASSWORD_DEFAULT);

try {
    $conn->begin_transaction();

    // Insertar en 'Usuarios'
    $rol = 'Operador';
    $stmt1 = $conn->prepare("INSERT INTO Usuarios (nombre_completo, email, hash_password, rol) VALUES (?, ?, ?, ?)");
    $stmt1->bind_param("ssss", $nombre_completo, $email, $hash_contrasena, $rol);
    $stmt1->execute();
    $id_usuario_nuevo = $conn->insert_id;
    $stmt1->close();

    // Insertar en 'Perfiles_Operador'
    $stmt2 = $conn->prepare("INSERT INTO Perfiles_Operador (id_usuario, municipio, telefono_contacto) VALUES (?, ?, ?)");
    $stmt2->bind_param("iss", $id_usuario_nuevo, $municipio, $telefono_contacto);
    $stmt2->execute();
    $stmt2->close();

    $conn->commit();
    
    // ÉXITO: Enviar mensaje de éxito al login
    $_SESSION['exito_registro'] = "¡Registro exitoso! Ya puedes iniciar sesión.";
    header("Location: ../auth_operador.php"); // <-- Redirige a auth_operador.php
    exit;

} catch (mysqli_sql_exception $e) {
    $conn->rollback();
    if ($e->getCode() == 1062) {
        redirigir_con_error("El correo electrónico '$email' ya está registrado.");
    } else {
        redirigir_con_error("Error de base de datos: " . $e->getMessage());
    }
}
$conn->close();
?>