<?php
// 1. Iniciar la sesión
session_start();

// 2. Seguridad: Verificar que el usuario sea un 'Operador' logueado
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] !== 'Operador') {
    // Si no es un operador, no tiene nada que hacer aquí.
    die("Acceso denegado.");
}

// 3. Incluir la conexión a la base de datos
require_once '../conexion.php';
require_once 'audit_helper.php';
$auditoria = new AuditoriaHelper();
$auditoria->clear_vars();
$auditoria->config_audit();
// 4. Obtener los datos de la URL (GET)
$accion = $_GET['accion'] ?? '';
$id_reserva = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Obtener el ID de perfil del operador desde la sesión (lo guardamos en el panel)
$id_perfil_operador = $_SESSION['id_perfil_operador'] ?? 0;

// 5. Validar los datos
if ($id_reserva === false || $id_perfil_operador === 0) {
    die("Error: Faltan datos o son incorrectos para procesar la reserva.");
}

if ($accion !== 'Confirmada' && $accion !== 'Rechazada') {
    die("Error: Acción no válida.");
}

// 6. Lógica de Base de Datos: LLAMAR AL PROCEDIMIENTO ALMACENADO
// Esta es la conexión clave con la Fase 2 (Diseño de BD)
try {
    // Preparamos la llamada al procedimiento que creamos en la BD
    // CALL sp_Gestionar_Reserva(IN _id_reserva, IN _id_perfil_operador, IN _nuevo_estado, OUT _resultado)
    $stmt = $conn->prepare("CALL sp_Gestionar_Reserva(?, ?, ?, @resultado)");
    
    // Vinculamos los parámetros
    $stmt->bind_param("iis", $id_reserva, $id_perfil_operador, $accion);
    
    // Ejecutamos la llamada
    $stmt->execute();
    $stmt->close();

    // 7. Obtener el resultado (el parámetro OUT)
    $resultado_query = $conn->query("SELECT @resultado AS resultado");
    $resultado = $resultado_query->fetch_assoc()['resultado'];
    
    if (strpos($resultado, 'ERROR:') === 0) {
        // Si el procedimiento devolvió un error (ej. "No tiene permiso")
        echo "Error del sistema: " . htmlspecialchars($resultado);
    } else {
        // ¡Éxito!
        echo "Éxito: " . htmlspecialchars($resultado);
    }

} catch (mysqli_sql_exception $e) {
    die("Error de base de datos al procesar la reserva: " . $e->getMessage());
}

$conn->close();

// 8. Redirigir de vuelta al panel
// (Mostramos el mensaje por 3 segundos antes de redirigir)
header("Refresh: 3; url=../panel_operador.php");
?>