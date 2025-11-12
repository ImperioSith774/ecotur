<?php
session_start();
require_once 'conexion.php';
require_once 'languages/LanguageManager.php';
$lang = LanguageManager::getInstance();

// Requerir login de Turista
if (!isset($_SESSION['id_usuario']) || ($_SESSION['rol_usuario'] ?? '') !== 'Turista') {
    header('Location: auth_turista.php');
    exit;
}

$id_turista = $_SESSION['id_usuario'];
$reservas = [];
$mensaje = '';
$tipo_mensaje = '';

// Procesar mensajes de sesión
if (isset($_SESSION['exito_reserva'])) {
    $mensaje = $_SESSION['exito_reserva'];
    $tipo_mensaje = 'success';
    unset($_SESSION['exito_reserva']);
}
if (isset($_SESSION['error_reserva'])) {
    $mensaje = $_SESSION['error_reserva'];
    $tipo_mensaje = 'error';
    unset($_SESSION['error_reserva']);
}

try {
    $stmt = $conn->prepare("
        SELECT 
            r.id_reserva,
            r.fecha_servicio,
            r.estado,
            r.fecha_solicitud,
            r.mensaje_turista,
            s.titulo_servicio,
            s.tipo_actividad,
            s.foto_portada_url,
            s.precio_estimado,
            p.municipio,
            u.nombre_completo as nombre_operador,
            u.email as email_operador,
            p.telefono_contacto,
            s.id_operador
        FROM Reservas r
        JOIN Servicios s ON r.id_servicio = s.id_servicio
        JOIN Perfiles_Operador p ON s.id_operador = p.id_perfil
        JOIN Usuarios u ON p.id_usuario = u.id_usuario
        WHERE r.id_turista = ?
        ORDER BY r.fecha_solicitud DESC
    ");
    $stmt->bind_param("i", $id_turista);
    $stmt->execute();
    $result = $stmt->get_result();
    $reservas = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    $mensaje = "Error al cargar las reservas: " . $e->getMessage();
    $tipo_mensaje = 'error';
}

$conn->close();

// Función para obtener el color del estado
function obtenerColorEstado($estado) {
    switch($estado) {
        case 'Pendiente':
            return '#f39c12';
        case 'Confirmada':
            return '#00a878';
        case 'Completada':
            return '#52b788';
        case 'Rechazada':
            return '#e74c3c';
        default:
            return '#636e72';
    }
}

// Función para obtener el ícono del estado
function obtenerIconoEstado($estado) {
    switch($estado) {
        case 'Pendiente':
            return 'fa-clock';
        case 'Confirmada':
            return 'fa-check-circle';
        case 'Completada':
            return 'fa-flag-checkered';
        case 'Rechazada':
            return 'fa-times-circle';
        default:
            return 'fa-question-circle';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Reservas - Choco EcoTur</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="public/css/reserva.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <a href="index.php" class="navbar-brand">
                <i class="fas fa-leaf"></i>
                Choco EcoTur
            </a>
            <div class="navbar-links">
                <a href="index.php">
                    <i class="fas fa-home"></i>
                    Inicio
                </a>
                <a href="reserva.php" style="background: rgba(255,255,255,0.2);">
                    <i class="fas fa-calendar-check"></i>
                    Mis Reservas
                </a>
                <a href="logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    Salir
                </a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="header">
            <h1>
                <i class="fas fa-calendar-check"></i>
                Mis Reservas
            </h1>
            <p>Gestiona y revisa tus reservas de servicios turísticos</p>
        </div>

        <?php if ($mensaje): ?>
            <div class="alert alert-<?= $tipo_mensaje ?>">
                <i class="fas fa-<?= $tipo_mensaje === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <?php if (empty($reservas)): ?>
            <div class="empty-state">
                <i class="fas fa-calendar-times"></i>
                <h2>No tienes reservas aún</h2>
                <p>Comienza a explorar y reservar experiencias únicas en el Chocó</p>
                <a href="index_turista.php" class="btn btn-primary">
                    <i class="fas fa-search"></i>
                    Explorar Servicios
                </a>
            </div>
        <?php else: ?>
            <?php
            // Calcular estadísticas
            $total_reservas = count($reservas);
            $pendientes = count(array_filter($reservas, fn($r) => $r['estado'] === 'Pendiente'));
            $confirmadas = count(array_filter($reservas, fn($r) => $r['estado'] === 'Confirmada'));
            ?>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $total_reservas ?></h3>
                        <p>Total de Reservas</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon warning">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $pendientes ?></h3>
                        <p>Pendientes</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?= $confirmadas ?></h3>
                        <p>Confirmadas</p>
                    </div>
                </div>
            </div>

            <div class="reservas-grid">
                <?php foreach ($reservas as $reserva): ?>
                    <div class="reserva-card">
                        <div class="reserva-imagen">
                            <?php if (!empty($reserva['foto_portada_url'])): ?>
                                <img src="<?= htmlspecialchars($reserva['foto_portada_url']) ?>" 
                                     alt="<?= htmlspecialchars($reserva['titulo_servicio']) ?>">
                            <?php else: ?>
                                <img src="https://via.placeholder.com/250x300/2c7873/ffffff?text=Sin+Imagen" 
                                     alt="Sin imagen">
                            <?php endif; ?>
                            <div class="reserva-badge" style="background: <?= obtenerColorEstado($reserva['estado']) ?>">
                                <i class="fas <?= obtenerIconoEstado($reserva['estado']) ?>"></i>
                                <?= htmlspecialchars($reserva['estado']) ?>
                            </div>
                        </div>

                        <div class="reserva-content">
                            <div class="reserva-header">
                                <h3 class="reserva-titulo"><?= htmlspecialchars($reserva['titulo_servicio']) ?></h3>
                                <div class="reserva-meta">
                                    <div class="reserva-meta-item">
                                        <i class="fas fa-tag"></i>
                                        <span><?= htmlspecialchars($reserva['tipo_actividad']) ?></span>
                                    </div>
                                    <div class="reserva-meta-item">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <span><?= htmlspecialchars($reserva['municipio']) ?></span>
                                    </div>
                                    <div class="reserva-meta-item">
                                        <i class="fas fa-user"></i>
                                        <span><?= htmlspecialchars($reserva['nombre_operador']) ?></span>
                                    </div>
                                </div>
                            </div>

                            <div class="reserva-detalles">
                                <div class="detalle-row">
                                    <span class="detalle-label">
                                        <i class="fas fa-calendar-day"></i> Fecha del servicio
                                    </span>
                                    <span class="detalle-value">
                                        <?= date('d/m/Y', strtotime($reserva['fecha_servicio'])) ?>
                                    </span>
                                </div>
                                <div class="detalle-row">
                                    <span class="detalle-label">
                                        <i class="fas fa-clock"></i> Fecha de solicitud
                                    </span>
                                    <span class="detalle-value">
                                        <?= date('d/m/Y H:i', strtotime($reserva['fecha_solicitud'])) ?>
                                    </span>
                                </div>
                                <?php if (!empty($reserva['precio_estimado'])): ?>
                                    <div class="detalle-row">
                                        <span class="detalle-label">
                                            <i class="fas fa-dollar-sign"></i> Precio estimado
                                        </span>
                                        <span class="detalle-value">
                                            $<?= number_format($reserva['precio_estimado'], 0, ',', '.') ?> COP
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($reserva['mensaje_turista'])): ?>
                                <div class="reserva-mensaje">
                                    <strong>Tu mensaje:</strong> <?= htmlspecialchars($reserva['mensaje_turista']) ?>
                                </div>
                            <?php endif; ?>

                            <div class="reserva-footer">
                                <div class="reserva-meta-item">
                                    <i class="fas fa-phone"></i>
                                    <span><?= htmlspecialchars($reserva['telefono_contacto'] ?? 'No disponible') ?></span>
                                </div>
                                <?php if ($reserva['estado'] === 'Confirmada'): ?>
                                    <a class="btn btn-primary" onclick="abrirModal('<?= htmlspecialchars($reserva['nombre_operador']) ?>', '<?= htmlspecialchars($_SESSION['id_usuario']) ?>', '<?= htmlspecialchars($reserva['id_operador']) ?>')" >
                                        <i class="fas fa-envelope"></i>
                                        Contactar Operador
                                    </a>
                                
                                <?php elseif ($reserva['estado'] === 'Completada'): ?>
                                    <form method="POST" action="api/enviar_resena.php" class="reseña-form">
                                        <input type="hidden" name="id_reserva" value="<?= $reserva['id_reserva'] ?>">

                                        <div class="rating-group">
                                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                                <input type="radio" name="rating" id="star<?= $i ?>-<?= $reserva['id_reserva'] ?>" value="<?= $i ?>" required>
                                                <label for="star<?= $i ?>-<?= $reserva['id_reserva'] ?>" title="<?= $i ?> estrellas">
                                                    <i class="fa-solid fa-star"></i>
                                                </label>
                                            <?php endfor; ?>
                                        </div>

                                        <div class="input-group">
                                            <input name="message" type="text" placeholder="Escribe tu reseña..." required />
                                            <button type="submit" class="btn-enviar">
                                                <i class="fa-solid fa-paper-plane"></i> Enviar
                                            </button>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div id="modal-mensaje" class="modal-overlay" style="display: none;">
        <div class="modal">
            <span class="modal-close" onclick="cerrarModal()">&times;</span>
            <h2>Enviar mensaje al operador</h2>
            <p id="modal-operador"></p>

            <form method="POST" action="api/enviar_mensaje.php">
                <input type="hidden" name="id_reserva" id="modal-id-reserva">
                <input type="hidden" name="id_operador" id="modal-id-operador">
                <textarea name="mensaje" placeholder="Escribe tu mensaje aquí..." required></textarea>
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModal()"> Cancelar </button>
                    <button type="submit" class="btn btn-primary"> Enviar </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        window.addEventListener('load', function() {
            document.body.style.opacity = '0';
            setTimeout(() => {
                document.body.style.transition = 'opacity 0.5s ease';
                document.body.style.opacity = '1';
            }, 100);
        });

        function abrirModal(operador, idReserva, idoperador) {
            document.getElementById('modal-operador').textContent = 'Operador: ' + operador;
            document.getElementById('modal-id-reserva').value = idReserva;
            document.getElementById('modal-id-operador').value = idoperador;
            document.getElementById('modal-mensaje').style.display = 'flex';
        }

        function cerrarModal() {
            document.getElementById('modal-mensaje').style.display = 'none';
        }

        // Auto-ocultar mensajes de alerta después de 5 segundos
        const alert = document.querySelector('.alert');
        if (alert) {
            setTimeout(() => {
                alert.style.animation = 'slideOutUp 0.5s ease forwards';
                setTimeout(() => alert.remove(), 500);
            }, 5000);
        }
    </script>
</body>
</html>
