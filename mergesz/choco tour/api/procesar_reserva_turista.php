<?php
session_start();
require_once '../conexion.php';

// 1. Seguridad: Verificar que el usuario sea un 'Turista' logueado
if (!isset($_SESSION['id_usuario_turista']) || $_SESSION['rol_usuario_turista'] !== 'Turista') {
    die("Acceso denegado. Debes iniciar sesión como turista.");
}

// 2. Verificar que los datos lleguen por POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Acceso denegado.");
}

// 3. Obtener datos del formulario y de la sesión
$id_turista = $_SESSION['id_usuario_turista'];
$id_servicio = filter_input(INPUT_POST, 'id_servicio', FILTER_VALIDATE_INT);
$fecha_servicio = $_POST['fecha_servicio'] ?? '';
$mensaje_turista = trim($_POST['mensaje_turista'] ?? '');

// 4. Validar datos
if (empty($id_turista) || empty($id_servicio) || empty($fecha_servicio)) {
    die("Error: Faltan datos obligatorios (turista, servicio o fecha).");
}

// 5. Lógica de BD: LLAMAR AL PROCEDIMIENTO 'sp_CrearReserva'
try {
    $stmt = $conn->prepare("CALL sp_CrearReserva(?, ?, ?, ?, @resultado)");
    $stmt->bind_param("iiss", $id_turista, $id_servicio, $fecha_servicio, $mensaje_turista);
    $stmt->execute();
    $stmt->close();

    // 6. Obtener el resultado
    $resultado_query = $conn->query("SELECT @resultado AS resultado");
    $resultado = $resultado_query->fetch_assoc()['resultado'];
    
    if (strpos($resultado, 'ERROR:') === 0) {
        // El procedimiento devolvió un error (ej. "fecha ya pasó")
        echo "Error al crear la reserva: " . htmlspecialchars($resultado);
    } else {
        // ¡Éxito!
        echo "¡Reserva Solicitada con Éxito! Serás redirigido.";
    }

} catch (mysqli_sql_exception $e) {
    echo "Error de base de datos: " . $e->getMessage();
}

$conn->close();

// Redirigir de vuelta al panel del turista (o al index)
header("Refresh: 3; url=../index.php"); // Por ahora, lo mandamos al inicio
exit;
?>