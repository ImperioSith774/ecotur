<?php
session_start();
require_once '../conexion.php';

require_once 'audit_helper.php';
$auditoria = new AuditoriaHelper();
$auditoria->clear_vars();
$auditoria->config_audit();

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
function redirigir_con_error($mensaje) {
    $_SESSION['error_login'] = $mensaje;
    header("Location: ../auth_operador.php");
    exit;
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
    // 1. Buscar al usuario
    $stmt = $conn->prepare("SELECT * FROM Usuarios WHERE email = ? AND rol = 'Operador'");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows === 0) {
        redirigir_con_error("Usuario no encontrado o no es un Operador.");
    }
    $usuario = $resultado->fetch_assoc();
    $stmt->close();
    if($usuario['eliminado']){
        redirigir_con_error("Usuario no encontrado o no es un Operador.");
    }
    $fecha_bloqueo = new DateTime($usuario['cuenta_bloqueada_hasta']);
    
    $ahora = new DateTime();
    // 2. VERIFICAR BLOQUEO PRIMERO (LÓGICA CORREGIDA)
    if ($usuario['cuenta_bloqueada_hasta'] != NULL) {
        
        if ($ahora < $fecha_bloqueo) {
            // La cuenta AÚN ESTÁ BLOQUEADA. Detener todo y mostrar error.
            redirigir_con_error("Cuenta bloqueada. Intente de nuevo más tarde.");
        }
        // Si la hora actual es MAYOR, el bloqueo expiró, por lo que
        // permitimos que el script continúe y verifique la contraseña.
    }

    if($usuario['intentos_fallidos'] >= 3 && $fecha_bloqueo > $ahora){
        redirigir_con_error("Cuenta bloqueada. Intente de nuevo más tarde.");
    }

    // 3. Si no está bloqueado, VERIFICAR CONTRASEÑA
    $hashed_password = hash_password($usuario['hash_password']);
    if(is_plaintext_password($usuario['hash_password'])){
        $stmt = $conn->prepare("UPDATE usuarios set hash_password = ? WHERE email = ? AND rol = 'Operador'");
        $stmt->bind_param("ss", $hashed_password,$email); 
        $stmt->execute();
    }

    if (password_verify($contrasena_ingresada, $hashed_password)) {
        // --- EXITO ---
        $stmt_reset = $conn->prepare("UPDATE Usuarios SET intentos_fallidos = 0, cuenta_bloqueada_hasta = NULL WHERE id_usuario = ?");
        $stmt_reset->bind_param("i", $usuario['id_usuario']);
        $stmt_reset->execute();
        $stmt_reset->close();
        
        session_regenerate_id(true);
        $_SESSION['id_usuario'] = $usuario['id_usuario'];
        $_SESSION['nombre_usuario'] = $usuario['nombre_completo'];
        $_SESSION['rol_usuario'] = $usuario['rol'];
        
        header("Location: ../panel_operador.php"); 
        exit;

    } else {
        // --- FALLO ---
        $nuevos_intentos = $usuario['intentos_fallidos'] + 1;
        
        if ($nuevos_intentos >= 3) { // 3 intentos
            // Bloquear la cuenta por 2 minutos
            $stmt_bloquear = $conn->prepare("UPDATE Usuarios SET intentos_fallidos = ?, cuenta_bloqueada_hasta = NOW() + INTERVAL 2 MINUTE WHERE id_usuario = ?");
            $stmt_bloquear->bind_param("ii", $nuevos_intentos, $usuario['id_usuario']);
            $stmt_bloquear->execute();
            $stmt_bloquear->close();
            redirigir_con_error("Demasiados intentos. Cuenta bloqueada 2 minutos.");
        } else {
            // Solo registrar el intento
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