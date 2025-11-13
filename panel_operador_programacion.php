<?php
session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] !== 'Operador') {
    header("Location: auth_operador.php");
    exit;
}

require_once __DIR__ . '/components/query.php';

$id_usuario_logueado = $_SESSION['id_usuario'];
$nombre_operador = htmlspecialchars($_SESSION['nombre_usuario']);
$inicial_operador = strtoupper(substr($nombre_operador, 0, 1));

$sql = new Query();

$id_perfil_operador = $_SESSION['id_perfil_operador'] ?? 0;
if (!$id_perfil_operador) {
    $fila = $sql->query("SELECT id_perfil FROM V_Resumen_Operador WHERE id_usuario = :id", [":id" => $id_usuario_logueado])->fetch();
    $id_perfil_operador = $fila['id_perfil'];
    $_SESSION['id_perfil_operador'] = $id_perfil_operador;
}

$programacion = [];
try {
    $programacion = $sql->query("
        SELECT 
            r.id_reserva,
            s.titulo_servicio,
            r.fecha_servicio,
            u.nombre_completo AS turista,
            u.email,
            r.estado
        FROM reservas r
        JOIN servicios s ON r.id_servicio = s.id_servicio
        JOIN usuarios u ON r.id_turista = u.id_usuario
        WHERE s.id_operador = :id
          AND (r.estado = 'Confirmada' OR r.estado = 'Completada')
        ORDER BY r.fecha_servicio ASC
    ", [":id" => $id_perfil_operador])->fetchAll();
} catch (PDOException $e) {
    $error_carga = "Error al cargar la programación: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Programación - Chocó Ecotur</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css">
    <script src="https://unpkg.com/boxicons@2.1.4/dist/boxicons.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>
    <link rel="stylesheet" href="public/css/panel_operador.css">
</head>
<body>

<aside class="sidebar">
        <div class="sidebar-header">
            Chocó Ecotur
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="panel_operador.php">
                    <box-icon type='solid' name='dashboard'></box-icon>
                    <span>Dashboard</span>
                </a></li>
                <li><a href="mis_servicios.php">
                    <box-icon name='briefcase-alt-2' type='solid'></box-icon>
                    <span>Mis Servicios</span>
                </a></li>
                <li><a href="panel_operador_mensajes.php">
                    <box-icon name='message-square-dots' type='solid'></box-icon>
                    <span>Mensajes</span>
                </a></li>
                <li><a href="panel_operador_programacion.php" class="active">
                    <box-icon name='calendar' type='solid'></box-icon>
                    <span>Programación</span>
                </a></li>
                <li><a href="panel_operador_config.php">
                    <box-icon name='cog' type='solid'></box-icon>
                    <span>Configuración</span>
                </a></li>
            </ul>
        </nav>
        <div class="sidebar-footer">
            <a href="logout.php" class="logout-btn">
                <span>Cerrar Sesión</span>
                <box-icon name='exit' class="logout-arrow"></box-icon>
            </a>
        </div>
    </aside>

<main class="main-content">
    <header class="main-header">
        <h1>Programación</h1>
        <div class="user-profile">
            <div class="user-info">
                <div class="name"><?= $nombre_operador ?></div>
                <div class="role">Operador Turístico</div>
            </div>
            <div class="user-avatar"><?= $inicial_operador ?></div>
        </div>
    </header>

    <section class="calendar-section">
        <div id="calendar"></div>
    </section>
</main>

<!-- Modal -->
<div id="modalEvento" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Detalle de Reserva</h3>
            <button class="btn btn-close" onclick="cerrarModal()">X</button>
        </div>
        <div class="modal-body">
            <p><strong>Servicio:</strong> <span id="m-servicio"></span></p>
            <p><strong>Turista:</strong> <span id="m-turista"></span></p>
            <p><strong>Email:</strong> <span id="m-email"></span></p>
            <p><strong>Fecha:</strong> <span id="m-fecha"></span></p>
            <p><strong>Estado:</strong> <span id="m-estado"></span></p>
        </div>
        <div class="modal-footer">
            <button id="btnCompletar" class="btn btn-completar">Marcar como completada</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const eventos = [
        <?php foreach ($programacion as $evento): ?>
        {
            id: "<?= $evento['id_reserva'] ?>",
            title: "<?= addslashes($evento['titulo_servicio']) ?>",
            start: "<?= $evento['fecha_servicio'] ?>",
            extendedProps: {
                turista: "<?= addslashes($evento['turista']) ?>",
                email: "<?= addslashes($evento['email']) ?>",
                estado: "<?= $evento['estado'] ?>"
            },
            color: "<?= $evento['estado'] === 'Completada' ? '#2ecc71' : '#3498db' ?>"
        },
        <?php endforeach; ?>
    ];

    const calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
        initialView: 'listWeek',
        locale: 'es',
        height: 'auto',
        events: eventos,
        eventClick: function(info) {
            const e = info.event;
            document.getElementById('m-servicio').textContent = e.title;
            document.getElementById('m-turista').textContent = e.extendedProps.turista;
            document.getElementById('m-email').textContent = e.extendedProps.email;
            document.getElementById('m-fecha').textContent = e.start.toLocaleDateString('es-ES');
            document.getElementById('m-estado').textContent = e.extendedProps.estado;
            const btn = document.getElementById('btnCompletar');
            btn.style.display = e.extendedProps.estado === 'Completada' ? 'none' : 'inline-block';
            btn.onclick = function() {
                if (confirm("¿Marcar esta reserva como completada?")) {
                    window.location.href = `api/marcar_completada.php?id=${e.id}`;
                }
            };
            document.getElementById('modalEvento').classList.add('active');
        }
    });

    calendar.render();
});

function cerrarModal() {
    document.getElementById('modalEvento').classList.remove('active');
}
</script>

</body>
</html>
