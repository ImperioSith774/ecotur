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
            p.telefono_contacto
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
    <style>
        :root {
            --color-primario: #2c7873;
            --color-secundario: #00a878;
            --color-acento: #52b788;
            --color-fondo: #f8f9fa;
            --color-superficie: #ffffff;
            --color-texto: #2d3436;
            --color-texto-secundario: #636e72;
            --color-borde: #ced4da;
            --color-error: #e74c3c;
            --sombra-suave: 0 4px 20px rgba(44, 120, 115, 0.08);
            --radio-bordes: 15px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--color-fondo);
            color: var(--color-texto);
            min-height: 100vh;
        }

        .navbar {
            background: linear-gradient(135deg, var(--color-primario) 0%, var(--color-secundario) 100%);
            padding: 15px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .navbar-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .navbar-brand {
            color: white;
            font-size: 1.5rem;
            font-weight: 700;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .navbar-brand i {
            font-size: 1.8rem;
        }

        .navbar-links {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .navbar-links a {
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 8px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .navbar-links a:hover {
            background: rgba(255,255,255,0.2);
        }

        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .header {
            margin-bottom: 30px;
            animation: fadeInDown 0.6s ease;
        }

        .header h1 {
            font-size: 2.5rem;
            color: var(--color-primario);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header p {
            color: var(--color-texto-secundario);
            font-size: 1.1rem;
        }

        .alert {
            padding: 15px 20px;
            border-radius: var(--radio-bordes);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideInDown 0.5s ease;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid var(--color-secundario);
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid var(--color-error);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
            animation: fadeIn 0.8s ease;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: var(--radio-bordes);
            box-shadow: var(--sombra-suave);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 25px rgba(44, 120, 115, 0.15);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: white;
        }

        .stat-icon.primary {
            background: linear-gradient(135deg, var(--color-primario), var(--color-secundario));
        }

        .stat-icon.success {
            background: linear-gradient(135deg, var(--color-secundario), var(--color-acento));
        }

        .stat-icon.warning {
            background: linear-gradient(135deg, #f39c12, #e67e22);
        }

        .stat-info h3 {
            font-size: 2rem;
            color: var(--color-texto);
            margin-bottom: 5px;
        }

        .stat-info p {
            color: var(--color-texto-secundario);
            font-size: 0.95rem;
        }

        .reservas-grid {
            display: grid;
            gap: 25px;
        }

        .reserva-card {
            background: white;
            border-radius: var(--radio-bordes);
            box-shadow: var(--sombra-suave);
            overflow: hidden;
            display: grid;
            grid-template-columns: 250px 1fr;
            transition: all 0.3s ease;
            animation: fadeInUp 0.6s ease backwards;
        }

        .reserva-card:nth-child(1) { animation-delay: 0.1s; }
        .reserva-card:nth-child(2) { animation-delay: 0.2s; }
        .reserva-card:nth-child(3) { animation-delay: 0.3s; }

        .reserva-card:hover {
            box-shadow: 0 8px 30px rgba(44, 120, 115, 0.15);
            transform: translateY(-3px);
        }

        .reserva-imagen {
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, var(--color-primario), var(--color-secundario));
        }

        .reserva-imagen img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .reserva-card:hover .reserva-imagen img {
            transform: scale(1.05);
        }

        .reserva-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            color: white;
            backdrop-filter: blur(10px);
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .reserva-content {
            padding: 25px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .reserva-header {
            margin-bottom: 15px;
        }

        .reserva-titulo {
            font-size: 1.5rem;
            color: var(--color-texto);
            margin-bottom: 10px;
            font-weight: 700;
        }

        .reserva-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            color: var(--color-texto-secundario);
            font-size: 0.9rem;
        }

        .reserva-meta-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .reserva-meta-item i {
            color: var(--color-primario);
        }

        .reserva-detalles {
            background: var(--color-fondo);
            padding: 15px;
            border-radius: 10px;
            margin: 15px 0;
        }

        .detalle-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid var(--color-borde);
        }

        .detalle-row:last-child {
            border-bottom: none;
        }

        .detalle-label {
            color: var(--color-texto-secundario);
            font-weight: 600;
        }

        .detalle-value {
            color: var(--color-texto);
        }

        .reserva-mensaje {
            background: #f8f9fa;
            padding: 12px;
            border-left: 3px solid var(--color-acento);
            border-radius: 6px;
            margin: 15px 0;
            font-style: italic;
            color: var(--color-texto-secundario);
        }

        .reserva-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--color-primario), var(--color-secundario));
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(44, 120, 115, 0.3);
        }

        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: var(--radio-bordes);
            box-shadow: var(--sombra-suave);
            animation: fadeIn 0.8s ease;
        }

        .empty-state i {
            font-size: 5rem;
            color: var(--color-borde);
            margin-bottom: 20px;
        }

        .empty-state h2 {
            font-size: 1.8rem;
            color: var(--color-texto);
            margin-bottom: 10px;
        }

        .empty-state p {
            color: var(--color-texto-secundario);
            margin-bottom: 30px;
            font-size: 1.1rem;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 968px) {
            .reserva-card {
                grid-template-columns: 1fr;
            }

            .reserva-imagen {
                height: 200px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .header h1 {
                font-size: 2rem;
            }

            .navbar-content {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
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
                                    <a href="mailto:<?= htmlspecialchars($reserva['email_operador']) ?>" class="btn btn-primary">
                                        <i class="fas fa-envelope"></i>
                                        Contactar Operador
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Animación suave al cargar
        window.addEventListener('load', function() {
            document.body.style.opacity = '0';
            setTimeout(() => {
                document.body.style.transition = 'opacity 0.5s ease';
                document.body.style.opacity = '1';
            }, 100);
        });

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
