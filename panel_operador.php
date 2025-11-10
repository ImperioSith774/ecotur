
<?php
session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] !== 'Operador') {
    header("Location: auth_operador.php");
    exit;
}

// 3. Incluir la conexión a la base de datos
require_once __DIR__ . '/components/query.php';

// 4. Obtener los datos del operador desde la sesión
$id_usuario_logueado = $_SESSION['id_usuario'];
$nombre_operador = htmlspecialchars($_SESSION['nombre_usuario']);
$inicial_operador = strtoupper(substr($nombre_operador, 0, 1));

$sql = new Query();

$id_perfil_operador = 0;
try {
    
    if ($fila = $sql->query("SELECT id_perfil FROM V_Resumen_Operador WHERE id_usuario = :id", [":id" => $id_usuario_logueado])->fetch()) {
        $id_perfil_operador = $fila['id_perfil'];
    }

    $_SESSION['id_perfil_operador'] = $id_perfil_operador; // Guardar para la API
} catch (PDOException $e) {
    die("Error crítico al obtener el perfil del operador: " . $e->getMessage());
}

$reservas_pendientes = [];
try {
    $reservas_pendientes = $sql->query("SELECT 
                r.id_reserva, 
                r.fecha_servicio, 
                r.mensaje_turista,
                s.titulo_servicio,
                u.nombre_completo AS nombre_turista,
                u.email AS email_turista
            FROM reservas r
            JOIN servicios s ON r.id_servicio = s.id_servicio
            JOIN usuarios u ON r.id_turista = u.id_usuario
            WHERE s.id_operador = :id AND r.estado = 'Pendiente'
            ORDER BY r.fecha_solicitud ASC", [":id" => $id_perfil_operador])->fetchall();

} catch (PDOException $e) {
    $error_carga = "Error al cargar las reservas: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Operador - Chocó Ecotur</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/boxicons@2.1.4/dist/boxicons.js"></script>
    <link href="public/css/panel_operador.css" rel="stylesheet">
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
                                        <button 
                                            class="btn-aceptar" 
                                            onclick="abrirModal(<?= htmlspecialchars(json_encode($reserva)) ?>, 'aceptar')">
                                            Ver Detalles
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <!-- Modal de Detalles de Reserva -->
    <div id="modalReserva" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>
                    <box-icon name='info-circle' type='solid'></box-icon>
                    Detalles de la Reserva
                </h2>
                <button class="modal-close" onclick="cerrarModal()">×</button>
            </div>
            
            <div class="modal-body">
                <div class="info-group">
                    <label>Turista:</label>
                    <div class="value" id="modal-turista"></div>
                </div>

                <div class="info-group">
                    <label>Email:</label>
                    <div class="value" id="modal-email"></div>
                </div>

                <div class="info-group">
                    <label>Servicio:</label>
                    <div class="value" id="modal-servicio"></div>
                </div>

                <div class="info-group">
                    <label>Fecha del Servicio:</label>
                    <div class="value" id="modal-fecha"></div>
                </div>

                <div class="info-group" id="mensaje-container" style="display: none;">
                    <label>Mensaje del Turista:</label>
                    <div class="value" id="modal-mensaje"></div>
                </div>
            </div>

            <div class="modal-footer">
                <button class="btn-modal-cancelar" onclick="cerrarModal()">
                    Cerrar
                </button>
                <button class="btn-modal-rechazar" id="btn-rechazar-modal">
                    <box-icon name='x' color='white'></box-icon>
                    Rechazar
                </button>
                <button class="btn-modal-aceptar" id="btn-aceptar-modal">
                    <box-icon name='check' color='white'></box-icon>
                    Aceptar
                </button>
            </div>
        </div>
    </div>

    <script>
        let reservaActual = null;

        function abrirModal(reserva, accion) {
            reservaActual = reserva;
            
            // Llenar los datos en el modal
            document.getElementById('modal-turista').textContent = reserva.nombre_turista;
            document.getElementById('modal-email').textContent = reserva.email_turista;
            document.getElementById('modal-servicio').textContent = reserva.titulo_servicio;
            
            // Formatear la fecha
            const fecha = new Date(reserva.fecha_servicio + 'T00:00:00');
            const opciones = { year: 'numeric', month: 'long', day: 'numeric' };
            document.getElementById('modal-fecha').textContent = fecha.toLocaleDateString('es-ES', opciones);
            
            // Mostrar mensaje si existe
            const mensajeContainer = document.getElementById('mensaje-container');
            const mensajeElement = document.getElementById('modal-mensaje');
            if (reserva.mensaje_turista && reserva.mensaje_turista.trim() !== '') {
                mensajeElement.textContent = reserva.mensaje_turista;
                mensajeContainer.style.display = 'block';
            } else {
                mensajeContainer.style.display = 'none';
            }

            // Configurar los botones de acción
            document.getElementById('btn-aceptar-modal').onclick = function() {
                window.location.href = `api/procesar_reserva.php?accion=Confirmada&id=${reserva.id_reserva}`;
            };

            document.getElementById('btn-rechazar-modal').onclick = function() {
                if (confirm('¿Estás seguro de que deseas rechazar esta reserva?')) {
                    window.location.href = `api/procesar_reserva.php?accion=Rechazada&id=${reserva.id_reserva}`;
                }
            };

            // Mostrar el modal
            document.getElementById('modalReserva').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function cerrarModal() {
            document.getElementById('modalReserva').classList.remove('active');
            document.body.style.overflow = 'auto';
            reservaActual = null;
        }

        // Cerrar modal al hacer clic fuera
        document.getElementById('modalReserva').addEventListener('click', function(e) {
            if (e.target === this) {
                cerrarModal();
            }
        });

        // Cerrar modal con tecla ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                cerrarModal();
            }
        });
    </script>

</body>
</html>