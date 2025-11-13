<?php 
session_start();

if (!isset($_SESSION['id_admin']) || $_SESSION['rol_admin'] !== 'Admin') {
    header("Location: auth_admin.php");
    exit;
}

require_once '../conexion.php';

$nombre_admin = htmlspecialchars($_SESSION['nombre_admin']);
$inicial_admin = strtoupper(substr($nombre_admin, 0, 1));

$operadores = [];
try {
    $sql = "SELECT id_perfil, id_usuario, municipio, descripcion_bio, telefono_contacto, 
                   foto_url, validado, created_at, nombre_completo, email
            FROM V_Resumen_Operador
            ORDER BY created_at DESC";
    $resultado = $conn->query($sql);
    while ($fila = $resultado->fetch_assoc()) {
        $operadores[] = $fila;
    }
} catch (mysqli_sql_exception $e) {
    $error_carga = "Error al cargar los operadores: " . $e->getMessage();
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Operadores - Dashboard Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/boxicons@2.1.4/dist/boxicons.js"></script>
    <link href="../public/css/panel_admin.css" rel="stylesheet">
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-header">Admin Chocó Ecotur</div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="panel_admin.php"><box-icon type='solid' name='dashboard'></box-icon><span>Dashboard</span></a></li>
                <li><a href="panel_admin_operadores.php" class="active"><box-icon name='user-check' type='solid'></box-icon><span>Operadores</span></a></li>
                <li><a href="panel_admin_servicios.php"><box-icon name='briefcase-alt-2' type='solid'></box-icon><span>Servicios</span></a></li>
                <li><a href="panel_admin_auditoria.php">
                    <box-icon name='archive' type='solid'></box-icon>
                    <span>Auditoría</span>
                </a></li>
                <li><a href="panel_admin_config.php"><box-icon name='cog' type='solid'></box-icon><span>Configuración</span></a></li>
            </ul>
        </nav>
        <div class="sidebar-footer">
            <a href="../api/logout_admin.php" class="logout-btn">
                <span>Cerrar Sesión</span>
                <box-icon name='exit' class="logout-arrow"></box-icon>
            </a>
        </div>
    </aside>

    <main class="main-content">
        <header class="main-header">
            <h1>Operadores registrados</h1>
            <div class="user-profile">
                <div class="user-info">
                    <div class="name"><?= $nombre_admin ?></div>
                    <div class="role">Administrador</div>
                </div>
                <div class="user-avatar"><?= $inicial_admin ?></div>
            </div>
        </header>

        <section class="operadores-card">
            <div class="card-header">
                <h2>Total Operadores (<?= count($operadores) ?>)</h2>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Operador</th>
                            <th>Municipio</th>
                            <th>Teléfono</th>
                            <th>Estado</th>
                            <th>Registrado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (isset($error_carga)): ?>
                            <tr><td colspan="6" style="color: var(--color-error); text-align:center;"><?= htmlspecialchars($error_carga) ?></td></tr>
                        <?php elseif (empty($operadores)): ?>
                            <tr><td colspan="6" class="no-op">No hay operadores registrados.</td></tr>
                        <?php else: ?>
                            <?php foreach ($operadores as $op): ?>
                                <?php if($op['eliminado']) continue; ?>
                                <tr>
                                    <td>
                                        <img src="<?= htmlspecialchars($op['foto_url'] ?: '../public/img/user_default.png') ?>" class="foto-op">
                                        <strong><?= htmlspecialchars($op['nombre_completo']) ?></strong><br>
                                        <small><?= htmlspecialchars($op['email']) ?></small><br>
                                        <span class="bio"><?= htmlspecialchars(substr("Sin descripción",0,60)) ?>...</span>
                                    </td>
                                    <td><?= htmlspecialchars($op['municipio']) ?></td>
                                    <td><?= htmlspecialchars($op['telefono_contacto'] ?: '-') ?></td>
                                    <td>
                                        <span class="estado <?= $op['validado'] ? 'estado-validado' : 'estado-pendiente' ?>">
                                            <?= $op['validado'] ? 'Validado' : 'Pendiente' ?>
                                        </span>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($op['created_at'])) ?></td>
                                    <td class="acciones">
                                        <?php if (!$op['validado']): ?>
                                            <a href="../api/procesar_validacion.php?accion=aprobar&id=<?= $op['id_perfil'] ?>" class="btn-aprobar">Aprobar</a>
                                            <a href="../api/procesar_validacion.php?accion=rechazar&id=<?= $op['id_perfil'] ?>" class="btn-rechazar">Rechazar</a>
                                        <?php else: ?>
                                            <a href="../api/procesar_validacion.php?accion=desaprobar&id=<?= $op['id_perfil'] ?>" class="btn-rechazar">Desaprobar</a>
                                            <a href="../api/eliminar_operador.php?id=<?= $op['id_perfil'] ?>" class="btn-eliminar">Eliminar</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
