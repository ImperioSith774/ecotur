<?php
session_start();

require_once __DIR__ . "/components/query.php";

$sql = new Query();

$mensajes = $sql->query("select * from mensajes m where m.id_operador = :id", [":id"=> $_SESSION['id_perfil_operador']]);
$id_usuario_logueado = $_SESSION['id_usuario'];
$nombre_operador = $_SESSION['nombre_usuario'];
$inicial_operador = strtoupper(substr($nombre_operador, 0, 1));

$sql = new Query();

$id_perfil_operador = 0;
try {
    $fila = $sql->query("SELECT id_perfil FROM V_Resumen_Operador WHERE id_usuario = :id", [":id" => $id_usuario_logueado])->fetch();
    $id_perfil_operador = $fila['id_perfil'];
    $_SESSION['id_perfil_operador'] = $id_perfil_operador;
} catch (PDOException $e) {
    die("Error crítico al obtener el perfil del operador: " . $e->getMessage());
}


// Obtener los mensajes dirigidos a este operador
$mensajes = $sql->query("
    SELECT m.*, u.nombre_completo AS nombre_turista, u.email AS email_turista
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
                        <th>Leído</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($mensajes)): ?>
                        <tr>
                            <td colspan="4" class="no-reservas">No tienes mensajes aún.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($mensajes as $m): ?>
                        <tr class="<?= $m['leido'] ? '' : 'no-leido' ?>" data-id="<?= $m['id_mensaje'] ?>">
                            <td>
                                <?= htmlspecialchars($m['nombre_turista']) ?><br>
                                <small><?= htmlspecialchars($m['email_turista']) ?></small>
                            </td>
                            <td><?= htmlspecialchars($m['mensaje']) ?></td>
                            <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($m['fecha']))) ?></td>
                            <td><?= $m['leido'] ? '✔️' : '🔵' ?></td>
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
        <span class="close" onclick="cerrarModal()">&times;</span>
        <h3>Responder mensaje</h3>

        <p><strong>De:</strong> <span id="nombre_turista"></span></p>
        <p class="mensaje-label">Mensaje recibido:</p>
        <div id="mensaje_original" class="mensaje-box"></div>

        <form id="form-respuesta">
            <input type="hidden" id="id_mensaje" name="id_mensaje">
            <textarea name="respuesta" id="respuesta" rows="4" placeholder="Escribe tu respuesta aquí..." required></textarea>
            <div class="botones">
                <button type="button" class="btn-cancelar" onclick="cerrarModal()">Cancelar</button>
                <button type="submit" class="btn-enviar">Enviar</button>
            </div>
        </form>
    </div>
</div>


<script>
document.querySelectorAll('.bookings-table tbody tr').forEach(tr => {
    tr.addEventListener('click', () => {
        const nombre = tr.querySelector('td:nth-child(1)').innerText.split('\n')[0];
        const mensaje = tr.querySelector('td:nth-child(2)').innerText;
        const id = tr.getAttribute('data-id');

        document.getElementById('nombre_turista').innerText = nombre;
        document.getElementById('mensaje_original').innerText = mensaje;
        document.getElementById('id_mensaje').value = id;

        document.getElementById('modal-responder').style.display = 'flex';
    });
});

function cerrarModal() {
    document.getElementById('modal-responder').style.display = 'none';
}

document.getElementById('form-respuesta').addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);

    const res = await fetch('api/responder_mensaje.php', {
        method: 'POST',
        body: formData
    });

    const data = await res.text();
    alert(data);
    cerrarModal();
});
</script>
</body>
</html>