<?php
session_start();
require_once '../components/query.php';

$sql = new Query();

require_once 'audit_helper.php';
$auditoria = new AuditoriaHelper();
$auditoria->clear_vars();
$auditoria->config_audit();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash_error'] = 'Solicitud inválida.';
    header('Location: ../reserva.php');
    exit;
}

$id_reserva = $_POST['id_reserva'] ?? null;
$mensaje   = trim($_POST['mensaje'] ?? '');
$id_operador = $_POST['id_operador'] ?? null;

// Validaciones básicas
if (empty($id_reserva) || empty($mensaje) || empty($id_operador)) {
    $_SESSION['flash_error'] = 'Faltan datos para enviar el mensaje.';
    header('Location: ../reserva.php');
    exit;
}

try {
    $sql->query(
        "CALL sp_InsertMessage(:mensaje, :id_reserva, :id_operador)",
        [
            ':id_reserva' => $id_reserva,
            ':id_operador' => $id_operador,
            ':mensaje' => $mensaje
        ]
    );

    $_SESSION['flash_success'] = 'Mensaje enviado correctamente.';
} catch (PDOException $e) {
    // Si tu Query lanza otro tipo de excepción, ajústalo
    $_SESSION['flash_error'] = 'Error al enviar el mensaje: ' . $e->getMessage();
}

header('Location: ../reserva.php');
exit;
