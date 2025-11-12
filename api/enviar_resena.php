<?php
session_start();
require_once __DIR__ . '/../components/query.php';

if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../auth_turista.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = $_SESSION['rating'];
    $id_reserva = intval($_POST['id_reserva']);
    $mensaje = trim($_POST['message']);

    if ($mensaje === '') {
        die("El comentario no puede estar vacío.");
    }

    $sql = new Query();
    $sql->query("
        INSERT INTO resenas (id_reserva, calificacion, comentario) VALUES (:id_res, :rating, :comentario)", [
        ":id_res" => $id_reserva, ":rating" => $rating,
        ":comentario" => $mensaje
    ]);

    header("Location: ../mis_reservas.php?msg=reseña_enviada");
    exit;
}
