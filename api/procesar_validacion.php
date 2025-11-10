<?php
// 1. Iniciar la sesión
session_start();

// 2. Seguridad: Verificar que el usuario sea un 'Admin' logueado
if (!isset($_SESSION['id_admin']) || $_SESSION['rol_admin'] !== 'Admin') {
    die("Acceso denegado. Solo los administradores pueden realizar esta acción.");
}

// 3. Incluir la conexión (subir dos niveles)
require_once '../conexion.php';

// 4. Obtener los datos de la URL (GET)
$accion = $_GET['accion'] ?? '';
$id_perfil_a_validar = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Obtener el ID del admin que está realizando la acción
$id_admin_modificador = $_SESSION['id_admin'];

if ($id_perfil_a_validar === false || $id_perfil_a_validar === 0) {
    die("Error: ID de perfil no válido.");
}

try {
    if ($accion === 'aprobar') {
        // --- LÓGICA PARA APROBAR (HU-A2) ---
        $nuevo_estado = 1; // 1 = Validado
        
        $stmt = $conn->prepare("UPDATE Perfiles_Operador SET validado = ? WHERE id_perfil = ?");
        $stmt->bind_param("ii", $nuevo_estado, $id_perfil_a_validar);
        $stmt->execute();
        
        // ¡Este UPDATE dispara el Trigger 'trg_Auditoria_Operador' en la BD!
        
        // Ahora, actualizamos la tabla de auditoría para añadir QUIÉN lo hizo
        $stmt_audit = $conn->prepare("
            UPDATE Auditoria_Operadores 
            SET id_admin_modificador = ? 
            WHERE id_perfil_afectado = ? AND estado_nuevo = 1
            ORDER BY id_auditoria DESC 
            LIMIT 1
        ");
        $stmt_audit->bind_param("ii", $id_admin_modificador, $id_perfil_a_validar);
        $stmt_audit->execute();
        
        echo "¡Operador Aprobado! El registro de auditoría se ha creado.";

    } elseif ($accion === 'rechazar') {
        // --- LÓGICA PARA RECHAZAR ---
        // Rechazar podría significar borrar el perfil y el usuario.
        
        // 1. Obtener el id_usuario asociado al perfil
        $stmt_get_user = $conn->prepare("SELECT id_usuario FROM Perfiles_Operador WHERE id_perfil = ?");
        $stmt_get_user->bind_param("i", $id_perfil_a_validar);
        $stmt_get_user->execute();
        $resultado = $stmt_get_user->get_result();
        
        if ($fila = $resultado->fetch_assoc()) {
            $id_usuario_a_borrar = $fila['id_usuario'];
            
            // 2. Borrar al usuario. La BD (ON DELETE CASCADE) borrará el perfil.
            $stmt_delete = $conn->prepare("DELETE FROM Usuarios WHERE id_usuario = ?");
            $stmt_delete->bind_param("i", $id_usuario_a_borrar);
            $stmt_delete->execute();
            
            echo "Operador Rechazado y eliminado del sistema.";
        } else {
            echo "Error: No se encontró el perfil a rechazar.";
        }

    } else {
        echo "Error: Acción no reconocida.";
    }

} catch (mysqli_sql_exception $e) {
    die("Error de base de datos: " . $e->getMessage());
}

$conn->close();

// Redirigir de vuelta al panel
header("Refresh: 3; url=../admin/panel_admin.php");
exit;
?>