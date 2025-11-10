<?php
// 1. Iniciar la sesión
session_start();

// 2. Seguridad: Verificar que el usuario sea un 'Operador' logueado
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] !== 'Operador') {
    header("Location: auth_operador.php");
    exit;
}

// 3. Incluir la conexión a la base de datos
require_once 'conexion.php';

// 4. Obtener los datos del operador desde la sesión
$id_usuario_logueado = $_SESSION['id_usuario'];
$nombre_operador = htmlspecialchars($_SESSION['nombre_usuario']);
$inicial_operador = strtoupper(substr($nombre_operador, 0, 1));

// 5. Lógica de Base de Datos: Obtener el ID del PERFIL del operador
$id_perfil_operador = 0;
try {
    $stmt_perfil = $conn->prepare("SELECT id_perfil FROM V_Resumen_Operador WHERE id_usuario = ?");
    $stmt_perfil->bind_param("i", $id_usuario_logueado);
    $stmt_perfil->execute();
    $resultado_perfil = $stmt_perfil->get_result();
    if ($fila = $resultado_perfil->fetch_assoc()) {
        $id_perfil_operador = $fila['id_perfil'];
    }
    $stmt_perfil->close();
    $_SESSION['id_perfil_operador'] = $id_perfil_operador; // Guardar para la API
} catch (mysqli_sql_exception $e) {
    die("Error crítico al obtener el perfil del operador: " . $e->getMessage());
}

if ($id_perfil_operador === 0) {
    die("Error: No se encontró un perfil de operador asociado a este usuario.");
}

// 6. Lógica de Base de Datos: Buscar reservas PENDIENTES (HU04)
$reservas_pendientes = [];
try {
    $sql = "SELECT 
                r.id_reserva, 
                r.fecha_servicio, 
                r.mensaje_turista,
                s.titulo_servicio,
                u.nombre_completo AS nombre_turista,
                u.email AS email_turista
            FROM Reservas r
            JOIN Servicios s ON r.id_servicio = s.id_servicio
            JOIN Usuarios u ON r.id_turista = u.id_usuario
            WHERE s.id_operador = ? AND r.estado = 'Pendiente'
            ORDER BY r.fecha_solicitud ASC";
            
    $stmt_reservas = $conn->prepare($sql);
    $stmt_reservas->bind_param("i", $id_perfil_operador);
    $stmt_reservas->execute();
    $resultado_reservas = $stmt_reservas->get_result();
    while ($fila = $resultado_reservas->fetch_assoc()) {
        $reservas_pendientes[] = $fila;
    }
    $stmt_reservas->close();
} catch (mysqli_sql_exception $e) {
    $error_carga = "Error al cargar las reservas: " . $e->getMessage();
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Operador - Chocó Ecotur</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/boxicons@2.1.4/dist/boxicons.js"></script>
    
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-header">
            Chocó Ecotur
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="panel_operador.php" class="active">
                    <box-icon type='solid' name='dashboard'></box-icon>
                    <span>Dashboard</span>
                </a></li>
                <li><a href="mis_servicios.php">
                    <box-icon name='briefcase-alt-2' type='solid'></box-icon>
                    <span>Mis Servicios</span>
                </a></li>
                <li><a href="#">
                    <box-icon name='message-square-dots' type='solid'></box-icon>
                    <span>Mensajes</span>
                </a></li>
                <li><a href="#">
                    <box-icon name='wallet' type='solid'></box-icon>
                    <span>Pagos</span>
                </a></li>
                <li><a href="#">
                    <box-icon name='cog' type='solid'></box-icon>
                    <span>Configuración</span>
                </a></li>
            </ul>
        </nav>
        <div class="sidebar-footer">
            <a href="api/logout_operador.php">
                <box-icon name='log-out' type='solid'></box-icon>
                <span>Cerrar Sesión</span>
            </a>
        </div>
    </aside>

    <main class="main-content">
        <header class="main-header">
            <h1>Dashboard</h1>
            <div class="user-profile">
                <div class="user-info">
                    <div class="name"><?= $nombre_operador ?></div>
                    <div class="role">Operador Turístico</div>
                </div>
                <div class="user-avatar">
                    <?= $inicial_operador ?>
                </div>
            </div>
        </header>

        <section class="bookings-card">
            <div class="card-header">
                <h2>Reservas Pendientes (<?= count($reservas_pendientes) ?>)</h2>
                <a href="#" class="view-all">Ver todas</a>
            </div>
            
            <div class="table-wrapper">
                <table class="bookings-table">
                    <thead>
                        <tr>
                            <th>Turista</th>
                            <th>Servicio</th>
                            <th>Fecha</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (isset($error_carga)): ?>
                            <tr>
                                <td colspan="5" style="color: var(--color-error); text-align: center;"><?= htmlspecialchars($error_carga) ?></td>
                            </tr>
                        <?php elseif (empty($reservas_pendientes)): ?>
                            <tr>
                                <td colspan="5" class="no-reservas">No tienes solicitudes pendientes por el momento.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($reservas_pendientes as $reserva): ?>
                                <tr>
                                    <td class="turista">
                                        <?= htmlspecialchars($reserva['nombre_turista']) ?><br>
                                        <small><?= htmlspecialchars($reserva['email_turista']) ?></small>
                                        
                                        <?php if (!empty($reserva['mensaje_turista'])): ?>
                                            <div class="turista-mensaje">
                                                <strong>Mensaje:</strong> "<?= htmlspecialchars($reserva['mensaje_turista']) ?>"
                                            </div>
                                        <?php endif; ?>
                                        </td>
                                    <td><?= htmlspecialchars($reserva['titulo_servicio']) ?></td>
                                    <td><?= htmlspecialchars(date("d/m/Y", strtotime($reserva['fecha_servicio']))) ?></td>
                                    <td>
                                        <span class="status-badge status-pendiente">Pendiente</span>
                                    </td>
                                    <td class="acciones">
                                        <a href="api/procesar_reserva.php?accion=Confirmada&id=<?= $reserva['id_reserva'] ?>" class="btn-aceptar">Aceptar (RF_5)</a>
                                        <a href="api/procesar_reserva.php?accion=Rechazada&id=<?= $reserva['id_reserva'] ?>" class="btn-rechazar">Rechazar (RF_5)</a>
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