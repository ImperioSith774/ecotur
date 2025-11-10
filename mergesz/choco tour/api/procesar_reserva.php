<?php
// 1. Iniciar la sesión
session_start();

// 2. Seguridad: Verificar que el usuario sea un 'Operador' logueado
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] !== 'Operador') {
    die("Acceso denegado. Solo los administradores pueden realizar esta acción.");
}

// 3. Incluir la conexión (subir dos niveles)
require_once '../conexion.php';

// 4. Obtener los datos de la URL (GET)
$accion = $_GET['accion'] ?? '';
$id_reserva = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$id_perfil_operador = $_SESSION['id_perfil_operador'] ?? 0;

// 5. Validar los datos
if ($id_reserva === false || $id_perfil_operador === 0 || ($accion !== 'Confirmada' && $accion !== 'Rechazada')) {
    die("Error: Datos no válidos.");
}

try {
    // 6. LLAMAR AL PROCEDIMIENTO ALMACENADO
    $stmt = $conn->prepare("CALL sp_Gestionar_Reserva(?, ?, ?, @resultado)");
    $stmt->bind_param("iis", $id_reserva, $id_perfil_operador, $accion);
    $stmt->execute();
    $stmt->close();

    // 7. Obtener el resultado (el parámetro OUT)
    $resultado_query = $conn->query("SELECT @resultado AS resultado");
    $resultado = $resultado_query->fetch_assoc()['resultado'];
    
    if (strpos($resultado, 'ERROR:') === 0) {
        // Si el procedimiento devolvió un error (ej. "No tiene permiso")
        echo "Error del sistema: " . htmlspecialchars($resultado);
    } else {
        
        // --- ¡NUEVA LÓGICA DE NOTIFICACIÓN! ---
        
        if ($accion === 'Confirmada') {
            
            // 8. Si la reserva fue CONFIRMADA, buscar los datos para el email
            $stmt_email = $conn->prepare(
                "SELECT 
                    u_turista.email AS email_turista, 
                    u_turista.nombre_completo AS nombre_turista, 
                    s.titulo_servicio,
                    u_operador.nombre_completo AS nombre_operador,
                    u_operador.email AS email_operador
                 FROM Reservas r
                 JOIN Usuarios u_turista ON r.id_turista = u_turista.id_usuario
                 JOIN Servicios s ON r.id_servicio = s.id_servicio
                 JOIN Perfiles_Operador po ON s.id_operador = po.id_perfil
                 JOIN Usuarios u_operador ON po.id_usuario = u_operador.id_usuario
                 WHERE r.id_reserva = ?");
            
            $stmt_email->bind_param("i", $id_reserva);
            $stmt_email->execute();
            $datos_email = $stmt_email->get_result()->fetch_assoc();
            
            if ($datos_email) {
                // 9. Construir y enviar el email
                $para_turista = $datos_email['email_turista'];
                $nombre_turista = $datos_email['nombre_turista'];
                $nombre_operador = $datos_email['nombre_operador'];
                $email_operador = $datos_email['email_operador'];
                $servicio_titulo = $datos_email['titulo_servicio'];
                
                $asunto = "¡Tu reserva ha sido Confirmada! (Chocó Ecotur - Reserva #$id_reserva)";
                
                // Cuerpo del Email
                $cuerpo = "Hola $nombre_turista,\n\n" .
                          "¡Buenas noticias! El operador '$nombre_operador' ha CONFIRMADO tu solicitud de reserva para:\n\n" .
                          "Servicio: $servicio_titulo\n" .
                          "ID de Reserva: $id_reserva\n\n" .
                          "Por favor, contacta directamente al operador a este email: $email_operador para coordinar los detalles del pago y el punto de encuentro.\n\n" .
                          "Gracias por usar Chocó Ecotur.";
                          
                $headers = "From: no-reply@chocoecotur.com\r\n" .
                           "Reply-To: $email_operador"; // El turista puede "responder" al operador

                // 10. Enviar el email
                // mail($para_turista, $asunto, $cuerpo, $headers);
                // Nota: mail() usualmente no funciona en XAMPP sin configurar un servidor SMTP.
                
                echo "¡Éxito! Reserva Confirmada. (Simulando envío de email a: " . htmlspecialchars($para_turista) . ")";
                
            } else {
                echo "¡Éxito! Reserva Confirmada. (Pero no se pudo encontrar el email del turista para notificar)";
            }
            
        } else {
            // (Si la acción fue 'Rechazada', también podríamos enviar un email)
            echo "¡Éxito! Reserva Rechazada.";
        }
        // --- FIN DE LA NUEVA LÓGICA ---
    }

} catch (mysqli_sql_exception $e) {
    die("Error de base de datos: " . $e->getMessage());
}

$conn->close();

// Redirigir de vuelta al panel
echo "<br>Redirigiendo al panel de operador...";
header("Refresh: 4; url=../panel_operador.php");
exit;
?>