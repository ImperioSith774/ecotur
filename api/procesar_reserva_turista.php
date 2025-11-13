<?php
session_start();
require_once '../conexion.php';

require_once __DIR__ . '/../components/query.php';

require_once 'audit_helper.php';
$auditoria = new AuditoriaHelper();
$auditoria->clear_vars();
$auditoria->config_audit();

function redirigir_con_error($mensaje, $back = '../index_turista.php') {
    $_SESSION['error_reserva'] = $mensaje;
    header("Location: $back");
    exit;
}

function redirigir_con_exito($mensaje, $url = '../reserva.php') {
    $_SESSION['exito_reserva'] = $mensaje;
    header("Location: $url");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir_con_error('Acceso denegado.');
}

// Verificar sesión de turista
if (!isset($_SESSION['id_usuario']) || ($_SESSION['rol_usuario'] ?? '') !== 'Turista') {
    redirigir_con_error('Debes iniciar sesión como Turista para reservar.', '../auth_turista.php');
}

$id_turista = $_SESSION['id_usuario'];
$id_servicio = intval($_POST['id_servicio'] ?? 0);
$fecha_servicio = $_POST['fecha_servicio'] ?? '';
$num_personas = intval($_POST['num_personas'] ?? 1);
$mensaje = trim($_POST['mensaje_turista'] ?? '');

// Validaciones básicas
if ($id_servicio <= 0 || empty($fecha_servicio) || $num_personas <= 0) {
    redirigir_con_error('Datos de reserva incompletos o inválidos.', '../servicio_detalle.php?id=' . $id_servicio);
}

// Validar que la fecha no sea en el pasado
if (strtotime($fecha_servicio) < strtotime(date('Y-m-d'))) {
    redirigir_con_error('No puedes reservar en una fecha que ya pasó.', '../servicio_detalle.php?id=' . $id_servicio);
}

try {
    // Usar el procedimiento almacenado sp_CrearReserva
    $stmt = $conn->prepare("CALL sp_CrearReserva(?, ?, ?, ?, @resultado)");
    $stmt->bind_param("iiss", $id_turista, $id_servicio, $fecha_servicio, $mensaje);
    $stmt->execute();
    $stmt->close();
    
    // Obtener el resultado del procedimiento
    $resultado_query = $conn->query("SELECT @resultado AS resultado");
    $resultado = $resultado_query->fetch_assoc()['resultado'];

    // Verificar el resultado
    if (strpos($resultado, 'ERROR:') === 0) {
        // Si hay error, extraer el mensaje
        $mensaje_error = str_replace('ERROR: ', '', $resultado);
        redirigir_con_error($mensaje_error, '../servicio_detalle.php?id=' . $id_servicio);
    } else {
        // Éxito
        redirigir_con_exito('¡Reserva creada exitosamente! Esperando confirmación del operador.');
    }

} catch (mysqli_sql_exception $e) {
    redirigir_con_error('Error de base de datos: ' . $e->getMessage(), '../servicio_detalle.php?id=' . $id_servicio);
}

AuditoriaHelper::clear_vars($sql);
$conn->close();
?>
