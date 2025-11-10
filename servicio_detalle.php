<?php
session_start();
require_once 'conexion.php';
require_once 'languages/LanguageManager.php';
$lang = LanguageManager::getInstance();

// Requerir login de Turista
$turista_logueado = isset($_SESSION['id_usuario']) && ($_SESSION['rol_usuario'] ?? '') === 'Turista';
$id_turista = $_SESSION['id_usuario'] ?? null;

$id_servicio = isset($_GET['id']) ? intval($_GET['id']) : 0;
$servicio = null;
$resenas = [];

if ($id_servicio > 0) {
    try {
        $sql = "SELECT 
                    s.id_servicio, s.titulo_servicio, s.descripcion_detallada, 
                    s.tipo_actividad, s.precio_estimado, s.foto_portada_url, 
                    s.municipio, s.nombre_operador, s.foto_operador,
                    (SELECT AVG(calificacion) FROM Resenas re JOIN Reservas r ON re.id_reserva = r.id_reserva WHERE r.id_servicio = s.id_servicio) AS calificacion_promedio,
                    (SELECT COUNT(*) FROM Resenas re JOIN Reservas r ON re.id_reserva = r.id_reserva WHERE r.id_servicio = s.id_servicio) AS total_resenas
                FROM V_Servicios_Publicos s
                WHERE s.id_servicio = ?
                LIMIT 1";
                
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_servicio);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows > 0) {
            $servicio = $resultado->fetch_assoc();
        }
        $stmt->close();
        
        // Obtener las reseñas
        $sql_resenas = "SELECT r.calificacion, r.comentario, u.nombre_completo AS nombre_turista
                        FROM Resenas r
                        JOIN Reservas res ON r.id_reserva = res.id_reserva
                        JOIN Usuarios u ON res.id_turista = u.id_usuario
                        WHERE res.id_servicio = ?
                        ORDER BY r.fecha_resena DESC";
        $stmt_resenas = $conn->prepare($sql_resenas);
        $stmt_resenas->bind_param("i", $id_servicio);
        $stmt_resenas->execute();
        $resultado_resenas = $stmt_resenas->get_result();
        while ($fila = $resultado_resenas->fetch_assoc()) {
            $resenas[] = $fila;
        }
        $stmt_resenas->close();

    } catch (mysqli_sql_exception $e) {
        $error_carga = "Error al cargar el servicio: " . $e->getMessage();
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $servicio ? htmlspecialchars($servicio['titulo_servicio']) : 'Servicio no encontrado' ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link href="public/css/servicio_detalle.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <?php if (isset($error_carga)): ?>
            <div class="error-banner">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($error_carga) ?>
            </div>
        <?php endif; ?>

        <?php if (!$servicio): ?>
            <div class="not-found">
                <i class="fas fa-search"></i>
                <h2>Servicio no encontrado</h2>
                <p>Lo sentimos, no se encontró el servicio que buscas.</p>
                <a href="index.php" class="btn-volver" style="display: inline-flex; width: auto; margin: 20px auto 0;">
                    <i class="fas fa-arrow-left"></i> Volver al inicio
                </a>
            </div>
        <?php else: ?>
            <!-- Hero Section -->
            <div class="hero-section" style="background-image: url('<?= htmlspecialchars($servicio['foto_portada_url'] ?? 'https://i.imgur.com/g8VbO5g.jpeg') ?>');">
                <div class="hero-overlay"></div>
                <div class="hero-content">
                    <span class="tipo-badge"><?= htmlspecialchars($servicio['tipo_actividad'] ?? 'Servicio') ?></span>
                    <h1 class="hero-title"><?= htmlspecialchars($servicio['titulo_servicio']) ?></h1>
                    <div class="hero-location">
                        <i class="bx bx-map"></i>
                        <?= htmlspecialchars($servicio['municipio']) ?>
                    </div>
                </div>
            </div>

            <!-- Contenido Principal -->
            <div class="main-content">
                <!-- Información del Servicio -->
                <div class="detalle-info">
                    <!-- Operador -->
                    <div class="operador-card">
                        <img src="<?= htmlspecialchars($servicio['foto_operador'] ?? 'https://i.imgur.com/T1h2O8p.png') ?>" alt="Operador">
                        <div class="operador-info">
                            <div class="nombre">Operado por <?= htmlspecialchars($servicio['nombre_operador'] ?? 'Operador') ?></div>
                            <?php if ($servicio['calificacion_promedio'] > 0): ?>
                                <div class="rating">
                                    <i class="fas fa-star" style="color: #ffc107;"></i>
                                    <?= number_format($servicio['calificacion_promedio'], 1) ?>
                                    (<?= $servicio['total_resenas'] ?> <?= $servicio['total_resenas'] == 1 ? 'reseña' : 'reseñas' ?>)
                                </div>
                            <?php else: ?>
                                <div class="rating">Aún sin reseñas</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Descripción -->
                    <h2 class="section-title">Descripción del Servicio</h2>
                    <div class="descripcion-text">
                        <?= nl2br(htmlspecialchars($servicio['descripcion_detallada'] ?? 'No hay descripción disponible.')) ?>
                    </div>

                    <!-- Reseñas -->
                    <div class="resenas-container">
                        <h2 class="section-title">Reseñas (<?= count($resenas) ?>)</h2>
                        <?php if (empty($resenas)): ?>
                            <p style="color: var(--color-texto-secundario); font-style: italic;">
                                Aún no hay reseñas para este servicio. ¡Sé el primero en dejar una!
                            </p>
                        <?php else: ?>
                            <?php foreach ($resenas as $resena): ?>
                                <div class="resena-card">
                                    <div class="resena-header">
                                        <div class="resena-autor"><?= htmlspecialchars($resena['nombre_turista']) ?></div>
                                        <div class="resena-rating">
                                            <?php for($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star<?= $i <= $resena['calificacion'] ? '' : '-o' ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <p class="resena-comentario"><?= htmlspecialchars($resena['comentario']) ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Sidebar de Reserva -->
                <aside class="reserva-sidebar">
                    <div class="precio-card">
                        <div class="precio-valor">
                            $<?= number_format($servicio['precio_estimado'] ?? 0, 0, ',', '.') ?> COP
                        </div>
                        <div class="precio-descripcion">
                            <?= ($servicio['tipo_actividad'] == 'Alojamiento') ? 'por noche' : 'por persona' ?>
                        </div>
                    </div>

                    <?php if ($turista_logueado): ?>
                        <button class="btn-reservar" onclick="abrirModal()">
                            <i class="fas fa-calendar-check"></i>
                            Reservar Ahora
                        </button>
                    <?php else: ?>
                        <div class="login-prompt">
                            <p><a href="auth_turista.php">Inicia sesión</a> para poder reservar este servicio</p>
                        </div>
                    <?php endif; ?>

                    <a href="index.php" class="btn-volver">
                        <i class="fas fa-arrow-left"></i>
                        Volver al inicio
                    </a>
                </aside>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal de Reserva -->
    <?php if ($servicio && $turista_logueado): ?>
    <div id="modalReserva" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>
                    <i class="fas fa-calendar-check"></i>
                    Realizar Reserva
                </h2>
                <button class="modal-close" onclick="cerrarModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form action="api/procesar_reserva_turista.php" method="POST" id="formReserva">
                <div class="modal-body">
                    <input type="hidden" name="id_servicio" value="<?= $servicio['id_servicio'] ?>">
                    <input type="hidden" name="id_turista" value="<?= $id_turista ?>">
                    
                    <div class="form-group">
                        <label>
                            <i class="fas fa-calendar-day"></i>
                            Fecha del servicio
                        </label>
                        <input type="date" name="fecha_servicio" required min="<?= date('Y-m-d') ?>">
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-users"></i>
                            Número de personas
                        </label>
                        <input type="number" name="num_personas" min="1" max="50" value="1" required>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-comment-dots"></i>
                            Mensaje para el operador (opcional)
                        </label>
                        <textarea name="mensaje_turista" placeholder="Ej: ¿El tour incluye almuerzo?"></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="cerrarModal()">
                        Cancelar
                    </button>
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-check-circle"></i>
                        Confirmar Reserva
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script>
        function abrirModal() {
            document.getElementById('modalReserva').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function cerrarModal() {
            document.getElementById('modalReserva').classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        // Cerrar modal al hacer clic fuera
        document.getElementById('modalReserva')?.addEventListener('click', function(e) {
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

        // Validación del formulario
        document.getElementById('formReserva')?.addEventListener('submit', function(e) {
            const fecha = document.querySelector('input[name="fecha_servicio"]').value;
            const hoy = new Date().toISOString().split('T')[0];
            
            if (fecha < hoy) {
                e.preventDefault();
                alert('La fecha del servicio debe ser igual o posterior a hoy.');
                return false;
            }

            const numPersonas = document.querySelector('input[name="num_personas"]').value;
            if (numPersonas < 1 || numPersonas > 50) {
                e.preventDefault();
                alert('El número de personas debe estar entre 1 y 50.');
                return false;
            }
        });

        // Animación suave al cargar
        window.addEventListener('load', function() {
            document.body.style.opacity = '0';
            setTimeout(() => {
                document.body.style.transition = 'opacity 0.5s ease';
                document.body.style.opacity = '1';
            }, 100);
        });
    </script>
</body>
</html>
