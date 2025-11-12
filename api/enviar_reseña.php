<?php
session_start();
require_once __DIR__ . '/../components/query.php';

if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../auth_turista.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_usuario = $_SESSION['id_usuario'];
    $id_reserva = intval($_POST['id_reserva']);
    $mensaje = trim($_POST['message']);

    if ($mensaje === '') {
        die("El comentario no puede estar vacío.");
    }

    $sql = new Query();

    // Obtiene el id_servicio asociado a la reserva
    $servicio = $sql->query("SELECT id_servicio FROM reservas WHERE id_reserva = :id", [":id" => $id_reserva])->fetch();

    if ($servicio) {
        $sql->query("
            INSERT INTO resenas (id_servicio, id_usuario, comentario, fecha)
            VALUES (:servicio, :usuario, :comentario, NOW())
        ", [
            ":servicio" => $servicio['id_servicio'],
            ":usuario" => $id_usuario,
            ":comentario" => $mensaje
        ]);
    }

    header("Location: ../mis_reservas.php?msg=reseña_enviada");
    exit;
}
