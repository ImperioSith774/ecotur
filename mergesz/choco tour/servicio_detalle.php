<?php
// 1. Iniciar la sesión
session_start();
require_once 'conexion.php';

// 2. Verificar si el turista está logueado
$turista_logueado = (isset($_SESSION['id_usuario_turista']) && $_SESSION['rol_usuario_turista'] === 'Turista');
$id_turista = $_SESSION['id_usuario_turista'] ?? 0;

// 3. Obtener el ID del servicio de la URL
$id_servicio = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id_servicio) {
    die("Error: Servicio no encontrado.");
}

// 4. Lógica de BD: Obtener los detalles del servicio
// Usamos la VISTA 'V_Servicios_Publicos' (ya que solo se pueden ver detalles de servicios validados)
$servicio = null;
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
    
    // 5. Lógica de BD: Obtener las reseñas (HU-T4)
    $resenas = [];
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

$conn->close();

if ($servicio === null && !isset($error_carga)) {
    die("Error: Servicio no encontrado o no está validado.");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($servicio['titulo_servicio'] ?? 'Detalle') ?> - Chocó Ecotur</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>

</head>
<body>

    <header class="header">
        <div class="container">
            <a href="index.php" class="logo">Chocó Ecotur</a>
            <nav class="nav-links">
                <?php if ($turista_logueado): ?>
                    <span>Hola, <?= htmlspecialchars($_SESSION['nombre_usuario_turista']) ?></span>
                    <a href="api/logout_turista.php" class="btn-primary" style="margin-left: 15px;">Cerrar Sesión</a>
                <?php else: ?>
                    <a href="auth_turista.php" class="btn-primary">Login / Registro</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="container">
        <?php if (isset($error_carga)): ?>
            <h1 style="color: red; text-align: center; margin-top: 50px;"><?= htmlspecialchars($error_carga) ?></h1>
        <?php elseif ($servicio): ?>
            
            <div class="detalle-wrapper">
                
                <div class="detalle-info">
                    <img class="detalle-img" src="<?= htmlspecialchars($servicio['foto_portada_url'] ?? 'https://i.imgur.com/g8VbO5g.jpeg') ?>" alt="<?= htmlspecialchars($servicio['titulo_servicio']) ?>">
                    
                    <span class="tipo-actividad"><?= htmlspecialchars(strtoupper($servicio['tipo_actividad'])) ?></span>
                    <h1><?= htmlspecialchars($servicio['titulo_servicio']) ?></h1>
                    
                    <div class="info-location">
                        <box-icon name='map' size='sm'></box-icon>
                        <?= htmlspecialchars($servicio['municipio']) ?>
                    </div>

                    <div class="operador-info">
                        <img src="<?= htmlspecialchars($servicio['foto_operador'] ?? 'https://i.imgur.com/T1h2O8p.png') ?>" alt="Foto del operador">
                        <div>
                            <div class="nombre">Operado por <?= htmlspecialchars($servicio['nombre_operador']) ?></div>
                            <?php if ($servicio['calificacion_promedio']): ?>
                                <div class="rating">
                                    &#9733; <?= number_format($servicio['calificacion_promedio'], 1) ?>
                                    (<?= $servicio['total_resenas'] ?> reseñas)
                                </div>
                            <?php else: ?>
                                <div class="rating">Aún sin reseñas</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="info-descripcion">
                        <h2>Descripción del Servicio</h2>
                        <p><?= nl2br(htmlspecialchars($servicio['descripcion_detallada'] ?? 'No hay descripción disponible.')) ?></p>
                    </div>

                    <div class="resenas-section">
                        <h2>Reseñas (<?= count($resenas) ?>)</h2>
                        <?php if (empty($resenas)): ?>
                            <p>Aún no hay reseñas para este servicio.</p>
                        <?php else: ?>
                            <?php foreach ($resenas as $resena): ?>
                                <div class="resena-card">
                                    <div class="rating">
                                        <?php for($i = 0; $i < 5; $i++): ?>
                                            <?= $i < $resena['calificacion'] ? '&#9733;' : '&#9734;' ?>
                                        <?php endfor; ?>
                                        <span class="nombre"><?= htmlspecialchars($resena['nombre_turista']) ?></span>
                                    </div>
                                    <p class="comentario"><?= htmlspecialchars($resena['comentario']) ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <aside class="reserva-box">
                    <div class="precio">
                        <?= htmlspecialchars($servicio['precio_estimado'] ?? 'Consultar') ?>
                        <span><?= ($servicio['tipo_actividad'] == 'Alojamiento') ? '/ noche' : '/ persona' ?></span>
                    </div>
                    <hr style="border:0; border-top:1px solid var(--color-borde); margin: 20px 0;">
                    
                    <form action="api/procesar_reserva_turista.php" method="POST">
                        <input type="hidden" name="id_servicio" value="<?= $servicio['id_servicio'] ?>">
                        <input type="hidden" name="id_turista" value="<?= $id_turista ?>">
                        
                        <div class="input-group">
                            <label for="fecha_servicio">Selecciona tu Fecha</label>
                            <input type="date" id="fecha_servicio" name="fecha_servicio" required min="<?= date('Y-m-d') ?>">
                        </div>
                        
                        <div class="input-group">
                            <label for="mensaje_turista">Mensaje al Operador (Opcional)</label>
                            <textarea id="mensaje_turista" name="mensaje_turista" rows="3" placeholder="Ej: ¿El tour incluye almuerzo?"></textarea>
                        </div>
                        
                        <?php if ($turista_logueado): ?>
                            <button type="submit" class="btn-reservar">Solicitar Reserva</button>
                        <?php else: ?>
                            <div class="login-prompt">
                                <a href="auth_turista.php">Inicia sesión</a> para poder reservar.
                            </div>
                        <?php endif; ?>
                    </form>
                </aside>
                
            </div>
            
        <?php endif; ?>
    </main>
</body>
</html>