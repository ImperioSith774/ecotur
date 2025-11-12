<?php
session_start();
require_once '../conexion.php';

if (!isset($_SESSION['id_admin']) || $_SESSION['rol_admin'] !== 'Admin') {
    header("Location: ../auth_admin.php");
    exit;
}

if (!isset($_GET['id'])) {
    die("Falta el parámetro ID.");
}

$id = (int) $_GET['id'];

try {
    // Primero eliminar registros relacionados si es necesario (mensajes, servicios, etc.)
    // Ejemplo: $conn->query("DELETE FROM servicios WHERE id_operador = $id");

    $stmt = $conn->prepare("DELETE FROM perfiles_operador WHERE id_perfil = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: ../admin/admin_operadores.php?msg=eliminado");
    exit;
} catch (Exception $e) {
    die("Error al eliminar operador: " . $e->getMessage());
}
?>
