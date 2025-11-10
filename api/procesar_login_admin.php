<?php
session_start();
// 1. Incluir la conexión (subir dos niveles)
require_once '../conexion.php';

function redirigir_con_error($mensaje) {
    $_SESSION['error_admin_login'] = $mensaje; // Sesión de error de ADMIN
    header("Location: ../admin/auth_admin.php"); // Redirigir al login de ADMIN
    exit;
}

function is_plaintext_password($pass){
    if((strpos($pass, "$2y$") === 0 || strpos($pass, "$2a$") === 0 || strpos($pass, "$2b$") === 0) && strlen($pass) === 60) {
        return false;
    }
    return true;
}

function hash_password($password) {
    if (is_plaintext_password($password)) {
        return password_hash($password, PASSWORD_BCRYPT);
    }
    return $password;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir_con_error("Acceso denegado.");
}

$email = trim($_POST['email']);
$contrasena_ingresada = $_POST['contrasena'];

if (empty($email) || empty($contrasena_ingresada)) {
    redirigir_con_error("Email y contraseña son obligatorios.");
}

try {
    // 2. Buscar al usuario y verificar que sea 'Admin'
    $stmt = $conn->prepare("SELECT * FROM Usuarios WHERE email = ? AND rol = 'Admin'");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows === 0) {
        redirigir_con_error("Credenciales incorrectas o sin permisos de Administrador.");
    }
    $usuario = $resultado->fetch_assoc();
    $stmt->close();

    // 3. Verificar bloqueo (igual que el operador)
    if ($usuario['cuenta_bloqueada_hasta'] != NULL) {
        $ahora = new DateTime();
        $fecha_bloqueo = new DateTime($usuario['cuenta_bloqueada_hasta']);
        if ($ahora < $fecha_bloqueo) {
            redirigir_con_error("Cuenta bloqueada. Intente de nuevo más tarde.");
        }
    }
    $hashed_password = $usuario['hash_password'];
    if(is_plaintext_password($hashed_password)){
        $hashed_password = hash_password($usuario['hash_password']);
        $stmt = $conn->prepare("UPDATE usuarios set hash_password = ? WHERE email = ? AND rol = 'Operador'");
        $stmt->bind_param("ss", $hashed_password,$email); 
        $stmt->execute();
    }
    
    // 4. Verificar contraseña
    if (password_verify($contrasena_ingresada, $hashed_password)) {
        // --- ÉXITO ---
        $stmt_reset = $conn->prepare("UPDATE Usuarios SET intentos_fallidos = 0, cuenta_bloqueada_hasta = NULL WHERE id_usuario = ?");
        $stmt_reset->bind_param("i", $usuario['id_usuario']);
        $stmt_reset->execute();
        $stmt_reset->close();
        
        // 5. Crear sesión de ADMIN
        session_regenerate_id(true);
        $_SESSION['id_admin'] = $usuario['id_usuario']; // Usamos un nombre de sesión distinto
        $_SESSION['nombre_admin'] = $usuario['nombre_completo'];
        $_SESSION['rol_admin'] = $usuario['rol'];
        
        // Redirigir al panel de administrador (que haremos después)
        header("Location: ../admin/panel_admin.php"); 
        exit;

    } else {
        // --- FALLO ---
        // (Lógica de bloqueo de 3 intentos / 2 minutos)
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