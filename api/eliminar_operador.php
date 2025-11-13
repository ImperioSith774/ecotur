<?php
session_start();
require_once '../components/query.php';

if (!isset($_SESSION['id_admin']) || $_SESSION['rol_admin'] !== 'Admin') {
    header("Location: ../auth_admin.php");
    exit;
}

if (!isset($_GET['id'])) {
    die("Falta el parámetro ID.");
}

$sql = new Query();

$id = (int) $_GET['id'];
require_once 'audit_helper.php';
$auditoria = new AuditoriaHelper();
$auditoria->clear_vars();
$auditoria->config_audit();
try {

    $idus = $sql->query("select id_usuario from perfiles_operador WHERE id_perfil = :i", [":i" => $id]);

    $sql->query("update usuarios set eliminado = 1 WHERE id_perfil = :i", [":i" => $idus]);
    $sql->prepare("update perfiles_operador set eliminado = 1 WHERE id_perfil = :i", [":i" => $id]);
    header("Location: ../admin/panel_admin_operadores.php");
    exit;
} catch (Exception $e) {
    die("Error al eliminar operador: " . $e->getMessage());
}
?>
