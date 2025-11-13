<?php
session_start();

require_once '../conexion.php';
require_once '../components/query.php';

function redirigir($tipo, $mensaje) {
    $_SESSION[$tipo . '_config'] = $mensaje;
    header("Location: ../configuracion_operador.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] !== 'Operador') {
    redirigir('error', 'Acceso denegado.');
}

$id_usuario = $_SESSION['id_usuario'];
$id_perfil = $_SESSION['id_perfil_operador'];
$accion = $_POST['accion'] ?? '';
$sql_pdo = new Query(); 
require_once 'audit_helper.php';
$auditoria = new AuditoriaHelper();
$auditoria->clear_vars();
$auditoria->config_audit();

try {
    switch ($accion) {
        case 'actualizar_perfil':
            // 1. ACTUALIZAR PERFIL PÚBLICO (perfiles_operador)
            $municipio = trim($_POST['municipio']);
            $telefono = trim($_POST['telefono_contacto']);
            $descripcion = trim($_POST['descripcion_bio']);
            
            // Lógica simple de FILE UPLOAD (omitiendo la seguridad real de subir archivos)
            $foto_url = ''; 
            if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] == 0) {
                 // En un entorno real, la foto se subiría aquí y se generaría una URL.
                 // Para la demo, asumimos que no se procesa la subida real.
                 $foto_url = 'public/img/perfil_' . $id_perfil . '.jpg';
            }

            $sql_pdo->query("UPDATE perfiles_operador SET municipio = :m, telefono_contacto = :t, descripcion_bio = :d, foto_url = :f WHERE id_perfil = :i", [
                ':m' => $municipio, 
                ':t' => $telefono, 
                ':d' => $descripcion,
                ':f' => $foto_url,
                ':i' => $id_perfil
            ]);

            redirigir('exito', 'Perfil público actualizado correctamente.');
            break;

        case 'actualizar_usuario':
            $nombre = trim($_POST['nombre_completo']);

            $sql_pdo->query("UPDATE usuarios SET nombre_completo = :n WHERE id_usuario = :i", [
                ':n' => $nombre, 
                ':i' => $id_usuario
            ]);
            // Actualizar la sesión para que el nombre se vea de inmediato
            $_SESSION['nombre_usuario'] = $nombre;
            
            redirigir('exito', 'Datos de cuenta actualizados correctamente.');
            break;
            
        case 'cambiar_password':
            // 3. CAMBIAR CONTRASEÑA (usuarios)
            $actual = $_POST['contrasena_actual'];
            $nueva = $_POST['contrasena_nueva'];
            $confirmar = $_POST['contrasena_confirmar'];
            
            // a. Obtener hash actual
            $hash_actual = $sql_pdo->query("SELECT hash_password FROM usuarios WHERE id_usuario = :i", [':i' => $id_usuario])->fetchColumn();
            
            // b. Validar
            if (!password_verify($actual, $hash_actual)) {
                redirigir('error', 'La contraseña actual ingresada es incorrecta.');
            }
            if ($nueva !== $confirmar) {
                redirigir('error', 'La nueva contraseña y la confirmación no coinciden.');
            }
            
            // c. Hashear y actualizar
            $nuevo_hash = password_hash($nueva, PASSWORD_DEFAULT);
            $sql_pdo->query("UPDATE usuarios SET hash_password = :h WHERE id_usuario = :i", [
                ':h' => $nuevo_hash, 
                ':i' => $id_usuario
            ]);
            
            redirigir('exito', 'Contraseña cambiada con éxito.');
            break;

        default:
            redirigir('error', 'Acción no reconocida.');
    }

} catch (PDOException $e) {
    // Si hay un error de base de datos (ej. PDO), capturarlo.
    redirigir('error', 'Error de BD: ' . $e->getMessage());
}

?>