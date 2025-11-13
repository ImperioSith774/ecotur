<?php
session_start();
require_once __DIR__ . "/../components/query.php";

// Verificar que el usuario esté logueado y sea operador
if (!isset($_SESSION['id_usuario']) || !isset($_SESSION['id_perfil_operador'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_mensaje = $_POST['id_mensaje'] ?? null;
    $id_operador = $_POST['id_operador'] ?? null;
    $mensaje = $_POST['mensaje'] ?? null;

    // Validar datos
    if (!$id_mensaje || !$id_operador || !$mensaje) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
        exit;
    }

    // Verificar que el operador tenga permisos para responder a este mensaje
    $sql = new Query();
    
    try {
        // Verificar que el mensaje pertenece a este operador
        $mensaje_original = $sql->query(
            "SELECT id_mensaje FROM mensajes WHERE id_mensaje = :id_mensaje AND id_operador = :id_operador",
            [':id_mensaje' => $id_mensaje, ':id_operador' => $id_operador]
        )->fetch();

        if (!$mensaje_original) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'No tienes permisos para responder a este mensaje']);
            exit;
        }

        // Obtener el id_usuario del mensaje original para la respuesta
        $mensaje_info = $sql->query(
            "SELECT id_usuario FROM mensajes WHERE id_mensaje = :id_mensaje",
            [':id_mensaje' => $id_mensaje]
        )->fetch();

        if (!$mensaje_info) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Mensaje no encontrado']);
            exit;
        }

        // Insertar la respuesta en la tabla respuestas
        $sql->query(
            "INSERT INTO respuestas (id_mensaje, id_usuario, id_operador, mensaje, fecha) 
             VALUES (:id_mensaje, :id_usuario, :id_operador, :mensaje, NOW())",
            [
                ':id_mensaje' => $id_mensaje,
                ':id_usuario' => $mensaje_info['id_usuario'],
                ':id_operador' => $id_operador,
                ':mensaje' => $mensaje
            ]
        );

        // Marcar el mensaje original como leído
        $sql->query(
            "UPDATE mensajes SET leido = 1 WHERE id_mensaje = :id_mensaje",
            [':id_mensaje' => $id_mensaje]
        );

        echo json_encode(['success' => true, 'message' => 'Respuesta enviada correctamente']);

    } catch (PDOException $e) {
        error_log("Error al responder mensaje: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
}
?>