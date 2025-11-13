<?php
session_start();
require_once __DIR__ . "/../components/query.php";

require_once 'audit_helper.php';
$auditoria = new AuditoriaHelper();
$auditoria->clear_vars();
$auditoria->config_audit();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_mensaje = $_POST['id_mensaje'] ?? null;
    $respuesta = $_POST['respuesta'] ?? null;

    if ($id_mensaje && $respuesta) {
        $sql = new Query();
        $sql->query("UPDATE mensajes SET respuesta = :respuesta WHERE id_mensaje = :id", [
            ':respuesta' => $respuesta,
            ':id' => $id_mensaje
        ]);
        echo "Respuesta enviada correctamente.";
    } else {
        echo "Error: datos incompletos.";
    }
}
?>