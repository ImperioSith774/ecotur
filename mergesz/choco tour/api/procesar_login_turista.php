<?php
session_start();
require_once '../conexion.php';

function redirigir_con_error($mensaje) {
    $_SESSION['error_login_turista'] = $mensaje;
    header("Location: ../auth_turista.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir_con_error("Acceso denegado.");
}

$email = trim($_POST['email']);
$contrasena_ingresada = $_POST['contrasena'];

// (Validaciones básicas...)

try {
    // 1. Buscar al usuario y verificar que sea 'Turista'
    $stmt = $conn->prepare("SELECT * FROM Usuarios WHERE email = ? AND rol = 'Turista'");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows === 0) {
        redirigir_con_error("Credenciales incorrectas o no eres un Turista.");
    }
    $usuario = $resultado->fetch_assoc();
    $stmt->close();

    // 2. Verificar bloqueo
    if ($usuario['cuenta_bloqueada_hasta'] != NULL) {
        $ahora = new DateTime();
        $fecha_bloqueo = new DateTime($usuario['cuenta_bloqueada_hasta']);
        if ($ahora < $fecha_bloqueo) {
            redirigir_con_error("Cuenta bloqueada. Intente de nuevo más tarde.");
        }
    }

    // 3. Verificar contraseña
    if (password_verify($contrasena_ingresada, $usuario['hash_password'])) {
        // --- ÉXITO ---
        $stmt_reset = $conn->prepare("UPDATE Usuarios SET intentos_fallidos = 0, cuenta_bloqueada_hasta = NULL WHERE id_usuario = ?");
        $stmt_reset->bind_param("i", $usuario['id_usuario']);
        $stmt_reset->execute();
        $stmt_reset->close();
        
        // 4. Crear sesión de TURISTA
        session_regenerate_id(true);
        $_SESSION['id_usuario_turista'] = $usuario['id_usuario']; // Sesión distinta
        $_SESSION['nombre_usuario_turista'] = $usuario['nombre_completo'];
        $_SESSION['rol_usuario_turista'] = $usuario['rol'];
        
        // Redirigir al ÍNDICE (página principal)
        header("Location: ../index.php"); 
        exit;

    } else {
        // --- FALLO ---
        $nuevos_intentos = $usuario['intentos_fallidos'] + 1;
        if ($nuevos_intentos >= 3) {
            $stmt_bloquear = $conn->prepare("UPDATE Usuarios SET intentos_fallidos = ?, cuenta_bloqueada_hasta = NOW() + INTERVAL 2 MINUTE WHERE id_usuario = ?");
            $stmt_bloquear->bind_param("ii", $nuevos_intentos, $usuario['id_usuario']);
            $stmt_bloquear->execute();
            $stmt_bloquear->close();
            redirigir_con_error("Demasiados intentos. Cuenta bloqueada 2 minutos.");
        } else {
            $stmt_intento = $conn->prepare("UPDATE Usuarios SET intentos_fallidos = ? WHERE id_usuario = ?");
            $stmt_intento->bind_param("ii", $nuevos_intentos, $usuario['id_usuario']);
            $stmt_intento->execute();
            $stmt_intento->close();
            redirigir_con_error("Contraseña incorrecta. Intente de nuevo.");
        }
    }

} catch (mysqli_sql_exception $e) {
    redirigir_con_error("Error de base de datos: " . $e->getMessage());
}
$conn->close();
?>