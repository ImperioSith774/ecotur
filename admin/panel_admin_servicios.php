<?php
session_start();
require_once '../components/query.php';

if (!isset($_SESSION['id_admin']) || $_SESSION['rol_admin'] !== 'Admin') {
    header("Location: ../auth_admin.php");
    exit;
}

// Obtener datos del admin para la barra superior
$nombre_admin = htmlspecialchars($_SESSION['nombre_admin']);
$inicial_admin = strtoupper(substr($nombre_admin, 0, 1));

// Manejo de búsqueda y filtros
$search = isset($_GET['search']) ? $_GET['search'] : '';
$tipo = isset($_GET['tipo']) ? $_GET['tipo'] : '';
$municipio = isset($_GET['municipio']) ? $_GET['municipio'] : '';

// Construcción de la consulta SQL
$sql = "SELECT * FROM v_servicios_publicos WHERE 1=1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (titulo_servicio LIKE ? OR descripcion_detallada LIKE ? OR nombre_operador LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if (!empty($tipo)) {
    $sql .= " AND tipo_actividad = ?";
    $params[] = $tipo;
}

if (!empty($municipio)) {
    $sql .= " AND municipio = ?";
    $params[] = $municipio;
}

// Orden por defecto
$sql .= " ORDER BY created_at DESC";

// Ejecutar consulta
$conn = new Query();
$result = $conn->query($sql, $params)->fetchAll();

// Obtener tipos y municipios únicos para los filtros
$tipos = $conn->query("SELECT DISTINCT tipo_actividad FROM v_servicios_publicos ORDER BY tipo_actividad")->fetchAll();
$municipios = $conn->query("SELECT DISTINCT municipio FROM v_servicios_publicos ORDER BY municipio")->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Servicios Registrados - Chocó Ecotur</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/boxicons@2.1.4/dist/boxicons.js"></script>
    <link href="../public/css/panel_admin.css" rel="stylesheet">
    <link href="../public/css/panel_admin_servicios.css" rel="stylesheet">
    <style>
        /* Estilos para los modales */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: #fff;
            margin: 5% auto;
            padding: 20px;
            border-radius: 8px;
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .modal-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e0e0e0;
        }

        .modal-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #2c3e50;
            margin: 0;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #7f8c8d;
            padding: 0;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .close-modal:hover {
            color: #e74c3c;
        }

        .servicio-detalle {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .servicio-imagen {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 8px;
        }

        .servicio-info {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .info-label {
            font-weight: 600;
            color: #2c3e50;
        }

        .info-value {
            color: #34495e;
            text-align: right;
        }

        .descripcion-completa {
            grid-column: 1 / -1;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 6px;
            margin-top: 10px;
        }

        /* Modal de confirmación */
        .confirm-modal .modal-content {
            max-width: 400px;
        }

        .confirm-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .btn-confirm {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
        }

        .btn-cancel {
            background: #95a5a6;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
        }

        .btn-confirm:hover {
            background: #c0392b;
        }

        .btn-cancel:hover {
            background: #7f8c8d;
        }

        /* Botones de acción en tabla */
        .acciones {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .btn-ver, .btn-eliminar {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.85rem;
            transition: all 0.3s ease;
        }

        .btn-ver {
            background: #3498db;
            color: white;
        }

        .btn-ver:hover {
            background: #2980b9;
        }

        .btn-eliminar {
            background: #e74c3c;
            color: white;
        }

        .btn-eliminar:hover {
            background: #c0392b;
        }

        @media (max-width: 768px) {
            .servicio-detalle {
                grid-template-columns: 1fr;
            }
            
            .modal-content {
                margin: 10% auto;
                width: 95%;
            }
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-header">
            Admin Chocó Ecotur
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="panel_admin_resumen.php"><box-icon name='archive' type='solid'></box-icon><span>Resumen</span></a></li>
                <li><a href="panel_admin.php">
                    <box-icon type='solid' name='dashboard'></box-icon>
                    <span>Dashboard</span>
                </a></li>
                <li><a href="panel_admin_operadores.php">
                    <box-icon name='user-check' type='solid'></box-icon>
                    <span>Operadores</span>
                </a></li>
                <li><a href="panel_admin_servicios.php" class="active">
                    <box-icon name='briefcase-alt-2' type='solid'></box-icon>
                    <span>Servicios</span>
                </a></li>
                <li><a href="panel_admin_auditoria.php">
                    <box-icon name='archive' type='solid'></box-icon>
                    <span>Auditoría</span>
                </a></li>
                <li><a href="panel_admin_config.php">
                    <box-icon name='cog' type='solid'></box-icon>
                    <span>Configuración</span>
                </a></li>
            </ul>
        </nav>
        <div class="sidebar-footer">
            <a href="../api/logout_admin.php" class="logout-btn">
                <span>Cerrar Sesión</span>
                <box-icon name='exit' class="logout-arrow"></box-icon>
            </a>
        </div>
    </aside>

    <main class="main-content">
        <header class="main-header">
            <h1>Servicios Registrados</h1>
            <div class="user-profile">
                <div class="user-info">
                    <div class="name"><?= $nombre_admin ?></div>
                    <div class="role">Administrador</div>
                </div>
                <div class="user-avatar">
                    <?= $inicial_admin ?>
                </div>
            </div>
        </header>

        <section class="servicios-card">
            <!-- Filtros de búsqueda -->
            <form method="GET" class="filtros-container">
                <div class="filtro-grupo">
                    <label for="search">Buscar</label>
                    <input type="text" id="search" name="search" placeholder="Título, descripción o operador..." value="<?= htmlspecialchars($search) ?>">
                </div>
                
                <div class="filtro-grupo">
                    <label for="tipo">Tipo de actividad</label>
                    <select id="tipo" name="tipo">
                        <option value="">Todos los tipos</option>
                        <?php foreach($tipos as $t): ?>
                            <option value="<?= htmlspecialchars($t['tipo_actividad']) ?>" <?= $tipo == $t['tipo_actividad'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($t['tipo_actividad']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filtro-grupo">
                    <label for="municipio">Municipio</label>
                    <select id="municipio" name="municipio">
                        <option value="">Todos los municipios</option>
                        <?php foreach($municipios as $m): ?>
                            <option value="<?= htmlspecialchars($m['municipio']) ?>" <?= $municipio == $m['municipio'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($m['municipio']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filtro-grupo">
                    <button type="submit" class="btn-filtrar">Filtrar</button>
                    <a href="?" class="btn-limpiar">Limpiar</a>
                </div>
            </form>
            
            <!-- Tabla de servicios -->
            <div class="table-wrapper">
                <table class="servicios-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Foto</th>
                            <th>Título</th>
                            <th>Descripción</th>
                            <th>Tipo</th>
                            <th>Municipio</th>
                            <th>Precio</th>
                            <th>Operador</th>
                            <th>Foto Operador</th>
                            <th>Fecha</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($result) > 0): ?>
                            <?php foreach($result as $s): ?>
                            <tr>
                                <td><?= $s['id_servicio'] ?></td>
                                <td>
                                    <?php if (!empty($s['foto_portada_url'])): ?>
                                        <img src="<?= htmlspecialchars($s['foto_portada_url']) ?>" alt="foto servicio" class="img-servicio">
                                    <?php else: ?>
                                        <div class="sin-imagen">Sin imagen</div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($s['titulo_servicio']) ?></td>
                                <td class="descripcion-celda" title="<?= htmlspecialchars($s['descripcion_detallada']) ?>">
                                    <?= substr(htmlspecialchars($s['descripcion_detallada']), 0, 60) ?>...
                                </td>
                                <td><?= htmlspecialchars($s['tipo_actividad']) ?></td>
                                <td><?= htmlspecialchars($s['municipio']) ?></td>
                                <td>$<?= number_format($s['precio_estimado'], 0, ',', '.') ?></td>
                                <td><?= htmlspecialchars($s['nombre_operador']) ?></td>
                                <td>
                                    <?php if (!empty($s['foto_operador'])): ?>
                                        <img src="<?= htmlspecialchars($s['foto_operador']) ?>" alt="foto operador" class="img-operador">
                                    <?php else: ?>
                                        <div class="sin-imagen">Sin foto</div>
                                    <?php endif; ?>
                                </td>
                                <td><?= date("d/m/Y", strtotime($s['created_at'])) ?></td>
                                <td class="acciones">
                                    <button type="button" class="btn-ver" onclick="mostrarDetalleServicio(<?= htmlspecialchars(json_encode($s)) ?>)">
                                        Ver
                                    </button>
                                    <button type="button" class="btn-eliminar" onclick="confirmarEliminar(<?= $s['id_servicio'] ?>, '<?= htmlspecialchars($s['titulo_servicio']) ?>')">
                                        Eliminar
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="11" class="no-resultados">
                                    No se encontraron servicios que coincidan con los criterios de búsqueda.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <!-- Modal para ver detalles del servicio -->
    <div id="modalDetalle" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Detalles del Servicio</h2>
                <button class="close-modal" onclick="cerrarModal('modalDetalle')">&times;</button>
            </div>
            <div id="detalle-servicio-content">
                <!-- Contenido dinámico se insertará aquí -->
            </div>
        </div>
    </div>

    <!-- Modal de confirmación para eliminar -->
    <div id="modalConfirmar" class="modal confirm-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Confirmar Eliminación</h2>
                <button class="close-modal" onclick="cerrarModal('modalConfirmar')">&times;</button>
            </div>
            <div id="confirmacion-content">
                <p>¿Está seguro de que desea eliminar el servicio "<span id="nombre-servicio-eliminar"></span>"?</p>
                <p class="advertencia"><strong>Advertencia:</strong> Esta acción no se puede deshacer.</p>
                <div class="confirm-actions">
                    <button class="btn-cancel" onclick="cerrarModal('modalConfirmar')">Cancelar</button>
                    <button class="btn-confirm" id="btn-confirmar-eliminar">Eliminar</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Función para mostrar el modal de detalles del servicio
        function mostrarDetalleServicio(servicio) {
            const modal = document.getElementById('modalDetalle');
            const content = document.getElementById('detalle-servicio-content');
            
            // Formatear el precio
            const precioFormateado = new Intl.NumberFormat('es-CO', {
                style: 'currency',
                currency: 'COP'
            }).format(servicio.precio_estimado);
            
            // Construir el contenido del modal
            content.innerHTML = `
                <div class="servicio-detalle">
                    <div>
                        ${servicio.foto_portada_url ? 
                            `<img src="${servicio.foto_portada_url}" alt="Foto del servicio" class="servicio-imagen">` : 
                            '<div class="sin-imagen" style="height: 200px; display: flex; align-items: center; justify-content: center; background: #f0f0f0; border-radius: 8px;">Sin imagen</div>'
                        }
                    </div>
                    <div class="servicio-info">
                        <div class="info-item">
                            <span class="info-label">ID:</span>
                            <span class="info-value">${servicio.id_servicio}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Título:</span>
                            <span class="info-value">${servicio.titulo_servicio}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Tipo:</span>
                            <span class="info-value">${servicio.tipo_actividad}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Municipio:</span>
                            <span class="info-value">${servicio.municipio}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Precio:</span>
                            <span class="info-value">${precioFormateado}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Operador:</span>
                            <span class="info-value">${servicio.nombre_operador}</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Fecha registro:</span>
                            <span class="info-value">${new Date(servicio.created_at).toLocaleDateString('es-ES')}</span>
                        </div>
                    </div>
                    <div class="descripcion-completa">
                        <strong>Descripción completa:</strong>
                        <p>${servicio.descripcion_detallada || 'Sin descripción disponible'}</p>
                    </div>
                </div>
            `;
            
            modal.style.display = 'block';
        }

        // Función para confirmar eliminación
        function confirmarEliminar(idServicio, nombreServicio) {
            const modal = document.getElementById('modalConfirmar');
            const nombreSpan = document.getElementById('nombre-servicio-eliminar');
            const btnConfirmar = document.getElementById('btn-confirmar-eliminar');
            
            nombreSpan.textContent = nombreServicio;
            
            // Configurar el evento de confirmación
            btnConfirmar.onclick = function() {
                eliminarServicio(idServicio);
            };
            
            modal.style.display = 'block';
        }

        // Función para eliminar el servicio
        function eliminarServicio(idServicio) {
            // Crear formulario dinámico para enviar la solicitud
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '../api/eliminar_servicio.php';
            
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'id';
            input.value = idServicio;
            
            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
        }

        // Función para cerrar modales
        function cerrarModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Cerrar modal al hacer clic fuera del contenido
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            });
        }

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const modals = document.querySelectorAll('.modal');
                modals.forEach(modal => {
                    modal.style.display = 'none';
                });
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            // Manejo de imágenes rotas
            const images = document.querySelectorAll('img');
            images.forEach(img => {
                img.addEventListener('error', function() {
                    this.alt = 'Imagen no disponible';
                    this.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjAiIGhlaWdodD0iNjAiIHZpZXdCb3g9IjAgMCA2MCA2MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3Qgd2lkdGg9IjYwIiBoZWlnaHQ9IjYwIiBmaWxsPSIjRTVFNUU1Ii8+CjxwYXRoIGQ9Ik0zMCAzNkMzMi4yMDkxIDM2IDM0IDM0LjIwOTEgMzQgMzJDMzQgMjkuNzkwOSAzMi4yMDkxIDI4IDMwIDI4QzI3Ljc5MDkgMjggMjYgMjkuNzkwOSAyNiAzMkMyNiAzNC4yMDkxIDI3Ljc5MDkgMzYgMzAgMzZaIiBmaWxsPSIjQkFCQUJBIi8+CjxwYXRoIGQ9Ik0zNiAyNkMzNiAyNy4xMDQ2IDM1LjEwNDYgMjggMzQgMjhDMzIuODk1NCAyOCAzMiAyNy4xMDQ2IDMyIDI2QzMyIDI0Ljg5NTQgMzIuODk1NCAyNCAzNCAyNEMzNS4xMDQ2IDI0IDM2IDI0Ljg5NTQgMzYgMjZaIiBmaWxsPSIjQkFCQUJBIi8+CjxwYXRoIGQ9Ik0yNCAzMkMyNCAzMy4xMDQ2IDIzLjEwNDYgMzQgMjIgMzRDMjAuODk1NCAzNCAyMCAzMy4xMDQ2IDIwIDMyQzIwIDMwLjg5NTQgMjAuODk1NCAzMCAyMiAzMEMyMy4xMDQ2IDMwIDI0IDMwLjg5NTQgMjQgMzJaIiBmaWxsPSIjQkFCQUJBIi8+CjxwYXRoIGQ9Ik0zOCAzOEMzOCAzOS4xMDQ2IDM3LjEwNDYgNDAgMzYgNDBIMjRDMjIuODk1NCA0MCAyMiAzOS4xMDQ2IDIyIDM4VjI2QzIyIDI0Ljg5NTQgMjIuODk1NCAyNCAyNCAyNEgzNkMzNy4xMDQ2IDI0IDM4IDI0Ljg5NTQgMzggMjZWMzhaIiBmaWxsPSIjQkFCQUJBIi8+Cjwvc3ZnPgo=';
                });
            });
        });
    </script>
</body>
</html>