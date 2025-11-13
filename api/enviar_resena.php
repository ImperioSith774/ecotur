<?php
session_start();
require_once __DIR__ . '/../components/query.php';

$sql = new Query();

require_once 'audit_helper.php';
$auditoria = new AuditoriaHelper();
$auditoria->clear_vars();
$auditoria->config_audit();

if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../auth_turista.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = $_POST['rating'];
    $id_reserva = intval($_POST['id_reserva']);
    $mensaje = trim($_POST['message']);

    if ($mensaje === '') {
        die("El comentario no puede estar vacío.");
    }
    $sql->query("
        INSERT INTO resenas (id_reserva, calificacion, comentario) VALUES (:id_res, :rating, :comentario)", [
        ":id_res" => $id_reserva, ":rating" => $rating,
        ":comentario" => $mensaje
    ]);

    header("Location: ../reserva.php");
    exit;
}
