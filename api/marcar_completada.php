<?php
require_once __DIR__ . '/../components/query.php';
session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] !== 'Operador') {
    header('Location: ../auth_operador.php');
    exit;
}

if (!isset($_GET['id'])) {
    die("Falta el parámetro 'id'");
}

$id = intval($_GET['id']);
$sql = new Query();

require_once 'audit_helper.php';
$auditoria = new AuditoriaHelper();
$auditoria->clear_vars();
$auditoria->config_audit();

try {
    $sql->query("UPDATE reservas SET estado = 'Completada' WHERE id_reserva = :id", [":id" => $id]);
    header("Location: ../panel_operador_programacion.php");
} catch (PDOException $e) {
    die("Error al actualizar: " . $e->getMessage());
}
