<?php
// 1. Iniciar la sesión
session_start();

// 2. Seguridad: Verificar que el usuario sea un 'Admin' logueado
if (!isset($_SESSION['id_admin']) || $_SESSION['rol_admin'] !== 'Admin') {
    die("Acceso denegado. Solo los administradores pueden realizar esta acción.");
}

require_once '../components/query.php';

$accion = $_GET['accion'] ?? '';
$id_perfil_a_validar = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$id_admin_modificador = $_SESSION['id_admin'];

if ($id_perfil_a_validar === false || $id_perfil_a_validar === 0) {
    die("Error: ID de perfil no válido.");
}

$sql = new Query(); 

try {
    if ($accion === 'aprobar') {
        // --- LÓGICA PARA APROBAR (HU-A2) ---
        $nuevo_estado = 1; 
        $sql->query("UPDATE Perfiles_Operador SET validado = :v WHERE id_perfil = :i", [":v" => $nuevo_estado, ":i" => $id_perfil_a_validar]);
        // ¡Este UPDATE dispara el Trigger 'trg_Auditoria_Operador' en la BD!
        
        // Ahora, actualizamos la tabla de auditoría para añadir QUIÉN lo hizo
        $stmt_audit = $conn->prepare("
            UPDATE Auditoria_Operadores 
            SET id_admin_modificador = :i 
            WHERE id_perfil_afectado = :ia AND estado_nuevo = 1
            ORDER BY id_auditoria DESC 
            LIMIT 1
        ", [":i" => $id_admin_modificador, ":ia" => $id_perfil_a_validar]);
        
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

    } elseif ($accion === 'desaprobar') {
        $sql->query("UPDATE perfiles_operador SET validado = 0 WHERE id_perfil = :id", [':id' => $id_perfil_a_validar]);
        echo "Operador desaprobado correctamente.";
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