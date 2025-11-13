<?php
// 1. Iniciar la sesión y verificar seguridad
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] !== 'Operador') {
    header("Location: auth_operador.php");
    exit;
}

// 2. Incluir la conexión a la base de datos
require_once __DIR__ . '/components/query.php';

// 3. Obtener datos de la sesión
$id_usuario_logueado = $_SESSION['id_usuario'];
$nombre_operador = htmlspecialchars($_SESSION['nombre_usuario']);
$inicial_operador = strtoupper(substr($nombre_operador, 0, 1));

$sql = new Query();

// 4. Obtener el ID del PERFIL del operador
$id_perfil_operador = 0;
try {
    if ($fila = $sql->query("SELECT id_perfil FROM V_Resumen_Operador WHERE id_usuario = :id", [":id" => $id_usuario_logueado])->fetch()) {
        $id_perfil_operador = $fila['id_perfil'];
    }
    $_SESSION['id_perfil_operador'] = $id_perfil_operador;
} catch (PDOException $e) {
    die("Error crítico al obtener el perfil del operador: " . $e->getMessage());
}

// 5. Lógica de BD: Buscar servicios EXISTENTES de este operador
$servicios_existentes = [];
try {
    $servicios_existentes = $sql->query(
        "SELECT id_servicio, titulo_servicio, tipo_actividad, precio_estimado, descripcion_detallada 
         FROM servicios 
         WHERE id_operador = :id 
         ORDER BY created_at DESC", 
        [":id" => $id_perfil_operador]
    )->fetchAll();
} catch (PDOException $e) {
    $error_carga = "Error al cargar tus servicios: " . $e->getMessage();
}

// 6. Revisar si hay mensajes de error/éxito (enviados por el procesador)
$error_form = $_SESSION['error_servicio'] ?? null;
$exito_form = $_SESSION['exito_servicio'] ?? null;
unset($_SESSION['error_servicio'], $_SESSION['exito_servicio']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Servicios - Chocó Ecotur</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="public/css/panel_operador.css" rel="stylesheet">
    <script src="https://unpkg.com/boxicons@2.1.4/dist/boxicons.js"></script>
    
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
                <li><a href="mis_servicios.php" class="active">
                    <box-icon name='briefcase-alt-2' type='solid'></box-icon>
                    <span>Mis Servicios</span>
                </a></li>
                <li><a href="panel_operador_mensajes.php">
                    <box-icon name='message-square-dots' type='solid'></box-icon>
                    <span>Mensajes</span>
                </a></li>
                <li><a href="panel_operador_programacion.php">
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
            <h1>Mis Servicios</h1>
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

        <div class="content-grid">
            
            <!-- Formulario para crear servicio -->
            <section class="form-card">
                <div class="card-header">
                    <h2>Crear Nuevo Servicio</h2>
                </div>
                
                <?php if ($error_form): ?>
                    <div class="alert-box alert-error"><?= htmlspecialchars($error_form) ?></div>
                <?php endif; ?>
                <?php if ($exito_form): ?>
                    <div class="alert-box alert-success"><?= htmlspecialchars($exito_form) ?></div>
                <?php endif; ?>

                <form action="api/procesar_servicio.php" method="POST">
                    <input type="hidden" name="accion" value="crear">
                    
                    <div class="input-group">
                        <label for="titulo">Título del Servicio</label>
                        <input type="text" id="titulo" name="titulo" placeholder="Ej: Tour Avistamiento de Ballenas" required>
                    </div>
                    
                    <div class="input-group">
                        <label for="tipo_actividad">Tipo de Actividad</label>
                        <select id="tipo_actividad" name="tipo_actividad" required>
                            <option value="">-- Seleccione un tipo --</option>
                            <option value="Tour">Tour (Recorrido)</option>
                            <option value="Alojamiento">Alojamiento (Posada)</option>
                            <option value="Transporte">Transporte (Lancha)</option>
                        </select>
                    </div>
                    
                    <div class="input-group">
                        <label for="precio">Precio Estimado</label>
                        <input type="text" id="precio" name="precio_estimado" placeholder="Ej: 150000" required>
                    </div>
                    
                    <div class="input-group">
                        <label for="descripcion">Descripción</label>
                        <textarea id="descripcion" name="descripcion" placeholder="Describe tu servicio..." required></textarea>
                    </div>
                    
                    <button type="submit" class="btn-submit">
                        <box-icon name='plus' color='white' size='xs'></box-icon>
                        Guardar Servicio
                    </button>
                </form>
            </section>
            
            <!-- Tabla de servicios existentes -->
            <section class="list-card">
                <div class="card-header">
                    <h2>Servicios Publicados (<?= count($servicios_existentes) ?>)</h2>
                </div>
                
                <div class="table-wrapper">
                    <table class="bookings-table">
                        <thead>
                            <tr>
                                <th>Título del Servicio</th>
                                <th>Tipo</th>
                                <th>Precio</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (isset($error_carga)): ?>
                                <tr>
                                    <td colspan="4" style="color: #dc3545; text-align: center;">
                                        <?= htmlspecialchars($error_carga) ?>
                                    </td>
                                </tr>
                            <?php elseif (empty($servicios_existentes)): ?>
                                <tr>
                                    <td colspan="4" class="no-reservas" style="text-align: center; padding: 20px;">
                                        Aún no has creado ningún servicio.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($servicios_existentes as $servicio): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($servicio['titulo_servicio']) ?></td>
                                        <td><?= htmlspecialchars($servicio['tipo_actividad']) ?></td>
                                        <td>$<?= number_format($servicio['precio_estimado'], 0, ',', '.') ?> COP</td>
                                        <td>
                                            <button 
                                                class="btn-ver-detalles" 
                                                onclick="abrirModal(<?= htmlspecialchars(json_encode($servicio)) ?>)">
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
        </div>
    </main>

    <!-- Modal de Detalles del Servicio -->
    <div id="modalServicio" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>
                    <box-icon name='info-circle' type='solid'></box-icon>
                    Detalles del Servicio
                </h2>
                <button class="modal-close" onclick="cerrarModal()">×</button>
            </div>
            
            <div class="modal-body">
                <div class="info-group">
                    <label>Título:</label>
                    <div class="value" id="modal-titulo"></div>
                </div>

                <div class="info-group">
                    <label>Tipo de Actividad:</label>
                    <div class="value" id="modal-tipo"></div>
                </div>

                <div class="info-group">
                    <label>Precio Estimado:</label>
                    <div class="value" id="modal-precio"></div>
                </div>

                <div class="info-group">
                    <label>Descripción:</label>
                    <div class="value" id="modal-descripcion"></div>
                </div>
            </div>

            <div class="modal-footer">
                <button class="btn-modal-cerrar" onclick="cerrarModal()">
                    Cerrar
                </button>
                <button class="btn-modal-editar" id="btn-editar-modal">
                    <box-icon name='edit' color='#333' size='xs'></box-icon>
                    Editar
                </button>
                <button class="btn-modal-eliminar" id="btn-eliminar-modal">
                    <box-icon name='trash' color='white' size='xs'></box-icon>
                    Eliminar
                </button>
            </div>
        </div>
    </div>

    <script>
        let servicioActual = null;

        function abrirModal(servicio) {
            servicioActual = servicio;
            
            // Llenar los datos en el modal
            document.getElementById('modal-titulo').textContent = servicio.titulo_servicio;
            document.getElementById('modal-tipo').textContent = servicio.tipo_actividad;
            document.getElementById('modal-precio').textContent = '$' + parseInt(servicio.precio_estimado).toLocaleString('es-CO') + ' COP';
            document.getElementById('modal-descripcion').textContent = servicio.descripcion_detallada || 'Sin descripción';

            // Configurar los botones de acción
            document.getElementById('btn-editar-modal').onclick = function() {
                // TODO: Implementar edición
                alert('Funcionalidad de edición en desarrollo');
            };

            document.getElementById('btn-eliminar-modal').onclick = function() {
                if (confirm('¿Estás seguro de que deseas eliminar este servicio?\n\nEsta acción no se puede deshacer.')) {
                    window.location.href = `api/procesar_servicio.php?accion=eliminar&id=${servicio.id_servicio}`;
                }
            };

            // Mostrar el modal
            document.getElementById('modalServicio').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function cerrarModal() {
            document.getElementById('modalServicio').classList.remove('active');
            document.body.style.overflow = 'auto';
            servicioActual = null;
        }

        // Cerrar modal al hacer clic fuera
        document.getElementById('modalServicio').addEventListener('click', function(e) {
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
