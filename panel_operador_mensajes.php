<?php
session_start();

require_once __DIR__ . "/components/query.php";

$sql = new Query();

// Obtener datos del usuario logueado
$id_usuario_logueado = $_SESSION['id_usuario'];
$nombre_operador = $_SESSION['nombre_usuario'];
$inicial_operador = strtoupper(substr($nombre_operador, 0, 1));

// Obtener el id_perfil del operador
$id_perfil_operador = 0;
try {
    $fila = $sql->query("SELECT id_perfil FROM V_Resumen_Operador WHERE id_usuario = :id", [":id" => $id_usuario_logueado])->fetch();
    $id_perfil_operador = $fila['id_perfil'];
    $_SESSION['id_perfil_operador'] = $id_perfil_operador;
} catch (PDOException $e) {
    die("Error crítico al obtener el perfil del operador: " . $e->getMessage());
}

// Obtener mensajes con información del turista
$mensajes = $sql->query("
    SELECT 
        m.id_mensaje,
        m.mensaje,
        m.fecha,
        m.leido,
        u.nombre_completo AS nombre_turista, 
        u.email AS email_turista,
        (SELECT COUNT(*) FROM respuestas r WHERE r.id_mensaje = m.id_mensaje) as tiene_respuesta
    FROM mensajes m
    JOIN usuarios u ON m.id_usuario = u.id_usuario
    WHERE m.id_operador = :id_operador
    ORDER BY m.fecha DESC
", [':id_operador' => $id_perfil_operador])->fetchAll();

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
    <link href="public/css/panel_operador_mensajes.css" rel="stylesheet">
</head>

<body>

<aside class="sidebar">
    <div class="sidebar-header">Chocó Ecotur</div>
    <nav class="sidebar-nav">
        <ul>
            <li><a href="panel_operador.php"><box-icon type='solid' name='dashboard'></box-icon><span>Dashboard</span></a></li>
            <li><a href="mis_servicios.php"><box-icon name='briefcase-alt-2' type='solid'></box-icon><span>Mis Servicios</span></a></li>
            <li><a href="mensajes.php" class="active"><box-icon name='message-square-dots' type='solid'></box-icon><span>Mensajes</span></a></li>
            <li><a href="panel_operador_programacion.php"><box-icon name='calendar' type='solid'></box-icon><span>Programacion</span></a></li>
            <li><a href="panel_operador_config.php"><box-icon name='cog' type='solid'></box-icon><span>Configuración</span></a></li>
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
        <h1>Mensajes Recibidos</h1>
        <div class="user-profile">
            <div class="user-info">
                <div class="name"><?= $nombre_operador ?></div>
                <div class="role">Operador Turístico</div>
            </div>
            <div class="user-avatar"><?= $inicial_operador ?></div>
        </div>
    </header>

    <section class="messages-card">
        <div class="card-header">
            <h2>Mensajes (<?= count($mensajes) ?>)</h2>
        </div>

        <div class="table-wrapper">
            <table class="bookings-table">
                <thead>
                    <tr>
                        <th>Turista</th>
                        <th>Mensaje</th>
                        <th>Fecha</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($mensajes)): ?>
                        <tr>
                            <td colspan="5" class="no-reservas">No tienes mensajes aún.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($mensajes as $m): ?>
                        <tr class="<?= $m['leido'] ? '' : 'no-leido' ?> <?= $m['tiene_respuesta'] ? 'tiene-respuesta' : '' ?>" 
                            data-id="<?= $m['id_mensaje'] ?>"
                            data-nombre="<?= htmlspecialchars($m['nombre_turista']) ?>"
                            data-mensaje="<?= htmlspecialchars($m['mensaje']) ?>"
                            data-email="<?= htmlspecialchars($m['email_turista']) ?>"
                            data-tiene-respuesta="<?= $m['tiene_respuesta'] ?>">
                            <td>
                                <strong><?= htmlspecialchars($m['nombre_turista']) ?></strong><br>
                                <small><?= htmlspecialchars($m['email_turista']) ?></small>
                            </td>
                            <td><?= htmlspecialchars($m['mensaje']) ?></td>
                            <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($m['fecha']))) ?></td>
                            <td>
                                <?php if ($m['tiene_respuesta']): ?>
                                    <span class="estado-respuesta">Respondido</span>
                                <?php else: ?>
                                    <?= $m['leido'] ? 'Leído' : 'Nuevo' ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button class="btn-responder" onclick="abrirModalResponder(this)">
                                    <?= $m['tiene_respuesta'] ? 'Ver Respuesta' : 'Responder' ?>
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

<div id="modal-responder" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modal-titulo">Responder mensaje</h3>
            <span class="close" onclick="cerrarModal()">&times;</span>
        </div>
        
        <div class="modal-body">
            <div class="info-group">
                <div class="info-item">
                    <strong>De:</strong>
                    <span id="nombre_turista"></span>
                </div>
                <div class="info-item">
                    <strong>Email:</strong>
                    <span id="email_turista"></span>
                </div>
            </div>
            
            <div class="info-group">
                <span class="mensaje-label">Mensaje recibido:</span>
                <div id="mensaje_original" class="mensaje-box"></div>
            </div>

            <form id="form-respuesta">
                <input type="hidden" id="id_mensaje" name="id_mensaje">
                <input type="hidden" id="id_operador" name="id_operador" value="<?= $id_perfil_operador ?>">
                <input type="hidden" id="id_usuario" name="id_usuario">
                
                <div class="info-group" id="grupo-respuesta">
                    <span class="mensaje-label" id="label-respuesta">Tu respuesta:</span>
                    <textarea name="mensaje" id="respuesta" rows="4" 
                              placeholder="Escribe tu respuesta aquí..." required></textarea>
                </div>
                
                <div class="botones">
                    <button type="button" class="btn-cancelar" onclick="cerrarModal()">Cancelar</button>
                    <button type="submit" class="btn-enviar" id="btn-enviar">Enviar respuesta</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let mensajeActual = null;

function abrirModalResponder(boton) {
    const fila = boton.closest('tr');
    mensajeActual = {
        id: fila.getAttribute('data-id'),
        nombre: fila.getAttribute('data-nombre'),
        mensaje: fila.getAttribute('data-mensaje'),
        email: fila.getAttribute('data-email'),
        tieneRespuesta: fila.getAttribute('data-tiene-respuesta') === '1'
    };

    // Actualizar contenido del modal
    document.getElementById('nombre_turista').textContent = mensajeActual.nombre;
    document.getElementById('email_turista').textContent = mensajeActual.email;
    document.getElementById('mensaje_original').textContent = mensajeActual.mensaje;
    document.getElementById('id_mensaje').value = mensajeActual.id;

    // Configurar según si ya tiene respuesta
    if (mensajeActual.tieneRespuesta) {
        document.getElementById('modal-titulo').textContent = 'Ver conversación';
        document.getElementById('label-respuesta').textContent = 'Respuesta anterior:';
        document.getElementById('respuesta').setAttribute('readonly', true);
        document.getElementById('respuesta').placeholder = 'Cargando respuesta anterior...';
        document.getElementById('btn-enviar').style.display = 'none';
        
        // Cargar la respuesta anterior
        cargarRespuestaAnterior(mensajeActual.id);
    } else {
        document.getElementById('modal-titulo').textContent = 'Responder mensaje';
        document.getElementById('label-respuesta').textContent = 'Tu respuesta:';
        document.getElementById('respuesta').removeAttribute('readonly');
        document.getElementById('respuesta').placeholder = 'Escribe tu respuesta aquí...';
        document.getElementById('respuesta').value = '';
        document.getElementById('btn-enviar').style.display = 'block';
    }

    document.getElementById('modal-responder').style.display = 'block';
}

async function cargarRespuestaAnterior(idMensaje) {
    try {
        const response = await fetch(`api/obtener_respuesta.php?id_mensaje=${idMensaje}`);
        const data = await response.json();
        
        if (data.success && data.respuesta) {
            document.getElementById('respuesta').value = data.respuesta.mensaje;
        } else {
            document.getElementById('respuesta').value = 'No se pudo cargar la respuesta.';
        }
    } catch (error) {
        console.error('Error al cargar la respuesta:', error);
        document.getElementById('respuesta').value = 'Error al cargar la respuesta.';
    }
}

function cerrarModal() {
    document.getElementById('modal-responder').style.display = 'none';
    mensajeActual = null;
}

document.getElementById('form-respuesta').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    if (mensajeActual && mensajeActual.tieneRespuesta) {
        cerrarModal();
        return;
    }

    const formData = new FormData(e.target);
    const btnEnviar = document.getElementById('btn-enviar');
    
    // Mostrar estado de carga
    btnEnviar.innerHTML = 'Enviando...';
    btnEnviar.disabled = true;

    try {
        const response = await fetch('api/responder_mensaje.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();
        
        if (result.success) {
            alert('Respuesta enviada correctamente.');
            // Recargar la página para actualizar el estado
            window.location.reload();
        } else {
            alert('Error: ' + result.message);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Error al enviar la respuesta.');
    } finally {
        btnEnviar.innerHTML = 'Enviar respuesta';
        btnEnviar.disabled = false;
    }
});

// Cerrar modal al hacer clic fuera
window.addEventListener('click', (e) => {
    const modal = document.getElementById('modal-responder');
    if (e.target === modal) {
        cerrarModal();
    }
});

// Cerrar modal con tecla Escape
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        cerrarModal();
    }
});
</script>
</body>
</html>