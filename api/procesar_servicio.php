<?php
// 1. Iniciar la sesión
session_start();

// 2. Seguridad: Verificar que el usuario sea un 'Operador' logueado
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] !== 'Operador') {
    die("Acceso denegado.");
}

// 3. Incluir la conexión (subir un nivel)
require_once '../conexion.php';

require_once 'audit_helper.php';
$auditoria = new AuditoriaHelper();
$auditoria->clear_vars();
$auditoria->config_audit();

// Función para redirigir con mensajes
function redirigir($tipo, $mensaje) {
    $_SESSION[$tipo . '_servicio'] = $mensaje; // $_SESSION['error_servicio'] o $_SESSION['exito_servicio']
    header("Location: ../mis_servicios.php");
    exit;
}

// 4. Verificar que la acción sea 'crear'
$accion = $_POST['accion'] ?? '';
if ($accion !== 'crear') {
    redirigir('error', 'Acción no reconocida.');
}

// 5. Obtener datos del formulario y de la sesión
$id_perfil_operador = $_SESSION['id_perfil_operador'] ?? 0;
$titulo = trim($_POST['titulo']);
$descripcion = trim($_POST['descripcion']);
$tipo_actividad = $_POST['tipo_actividad'];
$precio_estimado = trim($_POST['precio_estimado']);
/*
// 6. Validar datos
if (empty($titulo) || empty($tipo_actividad) || empty($precio_estimado) || $id_perfil_operador === 0) {
    redirigir('error', 'Faltan datos obligatorios (Título, Tipo, Precio) o ID de operador.');
}*/

// 7. Lógica de BD: LLAMAR AL PROCEDIMIENTO 'sp_CrearServicio'
try {
    $stmt = $conn->prepare("CALL sp_CrearServicio(?, ?, ?, ?, ?, @resultado)");
    $stmt->bind_param("issss", $id_perfil_operador, $titulo, $descripcion, $tipo_actividad, $precio_estimado);
    $stmt->execute();
    $stmt->close();

    // 8. Obtener el resultado
    $resultado_query = $conn->query("SELECT @resultado AS resultado");
    $resultado = $resultado_query->fetch_assoc()['resultado'];
    
    if (strpos($resultado, 'ERROR:') === 0) {
        // El procedimiento devolvió un error (ej. "perfil no validado")
        redirigir('error', $resultado);
    } else {
        // ¡Éxito!
        redirigir('exito', $resultado);
    }

} catch (mysqli_sql_exception $e) {
    redirigir('error', 'Error de base de datos: ' . $e->getMessage());
}

$conn->close();
?>