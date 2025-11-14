<?php
// 1. Iniciar la sesión
session_start();

// 2. Seguridad: Verificar que el usuario sea un 'Admin' logueado
if (!isset($_SESSION['id_admin']) || $_SESSION['rol_admin'] !== 'Admin') {
    header("Location: auth_admin.php");
    exit;
}

// 3. Incluir la conexión (subir un nivel)
require_once '../conexion.php';

// 4. Obtener los datos del Admin desde la sesión
$nombre_admin = htmlspecialchars($_SESSION['nombre_admin']);
$inicial_admin = strtoupper(substr($nombre_admin, 0, 1));

// 5. Lógica de Base de Datos: Buscar Operadores PENDIENTES (HU-A2)
$operadores_pendientes = [];
try {
    // Usamos la VISTA 'V_Resumen_Operador' que creamos
    $sql = "SELECT id_perfil, id_usuario, nombre_completo, email, municipio
            FROM V_Resumen_Operador
            WHERE validado = 0";
            
    $resultado = $conn->query($sql);
    
    while ($fila = $resultado->fetch_assoc()) {
        $operadores_pendientes[] = $fila;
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
    <title>Dashboard Admin - Chocó Ecotur</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/boxicons@2.1.4/dist/boxicons.js"></script>
    <link href="../public/css/panel_admin.css" rel="stylesheet">
    
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-header">
            Admin Chocó Ecotur
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="panel_admin_resumen.php"><box-icon name='analyse' type='solid'></box-icon><span>Resumen</span></a></li>
                <li><a href="panel_admin.php" class="active">
                    <box-icon type='solid' name='dashboard'></box-icon>
                    <span>Dashboard</span>
                </a></li>
                <li><a href="panel_admin_operadores.php">
                    <box-icon name='user-check' type='solid'></box-icon>
                    <span>Operadores</span>
                </a></li>
                <li><a href="panel_admin_servicios.php">
                    <box-icon name='briefcase-alt-2' type='solid'></box-icon>
                    <span>Servicios</span>
                </a></li>
                <li><a href="panel_admin_auditoria.php">
                    <box-icon name='archive' type='solid'></box-icon>
                    <span>Auditoría</span>
                </a></li>
                <li><a href="panel_admin_config.php">
                    <box-icon name='cog' type='solid'></box-icon>
                    <span>Configuración</span>
                </a></li>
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
            <h1>Dashboard</h1>
            <div class="user-profile">
                <div class="user-info">
                    <div class="name"><?= $nombre_admin ?></div>
                    <div class="role">Administrador</div>
                </div>
                <div class="user-avatar">
                    <?= $inicial_admin ?>
                </div>
            </div>
        </header>

        <section class="bookings-card">
            <div class="card-header">
                <h2>Operadores Pendientes de Validación (<?= count($operadores_pendientes) ?>)</h2>
            </div>
            
            <div class="table-wrapper">
                <table class="bookings-table">
                    <thead>
                        <tr>
                            <th>Nombre Operador</th>
                            <th>Email</th>
                            <th>Municipio</th>
                            <th>Acciones (HU-A2)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (isset($error_carga)): ?>
                            <tr>
                                <td colspan="4" style="color: var(--color-error); text-align: center;"><?= htmlspecialchars($error_carga) ?></td>
                            </tr>
                        <?php elseif (empty($operadores_pendientes)): ?>
                            <tr>
                                <td colspan="4" class="no-pendientes">No hay operadores pendientes de validación.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($operadores_pendientes as $operador): ?>
                                <tr>
                                    <td class="operador-nombre">
                                        <?= htmlspecialchars($operador['nombre_completo']) ?><br>
                                        <small>ID Perfil: <?= $operador['id_perfil'] ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($operador['email']) ?></td>
                                    <td><?= htmlspecialchars($operador['municipio']) ?></td>
                                    <td class="acciones">
                                        <a href="../api/procesar_validacion.php?accion=aprobar&id=<?= $operador['id_perfil'] ?>" class="btn-aprobar">Aprobar (RF_2)</a>
                                        <a href="../api/procesar_validacion.php?accion=rechazar&id=<?= $operador['id_perfil'] ?>" class="btn-rechazar">Rechazar</a>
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