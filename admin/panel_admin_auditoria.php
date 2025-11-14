<?php
session_start();

// Seguridad: verificar sesión activa y rol
if (!isset($_SESSION['id_admin']) || $_SESSION['rol_admin'] !== 'Admin') {
    header("Location: auth_admin.php");
    exit;
}

require_once '../conexion.php';

$id_admin = $_SESSION['id_admin'];
$nombre_admin = htmlspecialchars($_SESSION['nombre_admin']);
$inicial_admin = strtoupper(substr($nombre_admin, 0, 1));

// Obtener registros de auditoría con filtros mejorados
$registros_auditoria = [];
$filtro_fecha = $_GET['fecha'] ?? '';
$filtro_accion = $_GET['accion'] ?? '';
$filtro_tabla = $_GET['tabla'] ?? '';
$filtro_usuario = $_GET['usuario'] ?? '';
$filtro_estado = $_GET['estado'] ?? '';

try {
    $sql = "SELECT 
                id_auditoria,
                fecha_registro,
                usuario,
                tipo_usuario,
                id_usuario,
                accion,
                tabla_afectada,
                id_registro,
                descripcion,
                ip_address,
                user_agent,
                estado,
                detalles_error,
                valores_anteriores,
                valores_nuevos
            FROM auditoria WHERE 1=1";
    
    $params = [];
    $types = '';
    
    if (!empty($filtro_fecha)) {
        $sql .= " AND DATE(fecha_registro) = ?";
        $params[] = $filtro_fecha;
        $types .= 's';
    }
    
    if (!empty($filtro_accion)) {
        $sql .= " AND accion = ?";
        $params[] = $filtro_accion;
        $types .= 's';
    }
    
    if (!empty($filtro_tabla)) {
        $sql .= " AND tabla_afectada = ?";
        $params[] = $filtro_tabla;
        $types .= 's';
    }
    
    if (!empty($filtro_usuario)) {
        $sql .= " AND usuario LIKE ?";
        $params[] = '%' . $filtro_usuario . '%';
        $types .= 's';
    }
    
    if (!empty($filtro_estado)) {
        $sql .= " AND estado = ?";
        $params[] = $filtro_estado;
        $types .= 's';
    }
    
    // Ordenar por fecha más reciente primero
    $sql .= " ORDER BY fecha_registro DESC LIMIT 500";
    
    if (!empty($params)) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
    } else {
        $stmt = $conn->prepare($sql);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($fila = $result->fetch_assoc()) {
        $registros_auditoria[] = $fila;
    }
    
    $stmt->close();
    
    // Obtener estadísticas para los filtros
    $estadisticas = obtenerEstadisticasAuditoria($conn);
    
} catch (Exception $e) {
    $error_auditoria = "Error al cargar los registros de auditoría: " . $e->getMessage();
}

function obtenerEstadisticasAuditoria($conn) {
    $estadisticas = [
        'acciones' => [],
        'tablas' => [],
        'usuarios' => [],
        'estados' => []
    ];
    
    try {
        // Acciones más comunes
        $sql = "SELECT accion, COUNT(*) as total FROM auditoria GROUP BY accion ORDER BY total DESC LIMIT 10";
        $result = $conn->query($sql);
        while ($row = $result->fetch_assoc()) {
            $estadisticas['acciones'][] = $row;
        }
        
        // Tablas más auditadas
        $sql = "SELECT tabla_afectada, COUNT(*) as total FROM auditoria GROUP BY tabla_afectada ORDER BY total DESC";
        $result = $conn->query($sql);
        while ($row = $result->fetch_assoc()) {
            $estadisticas['tablas'][] = $row;
        }
        
        // Usuarios más activos
        $sql = "SELECT usuario, COUNT(*) as total FROM auditoria WHERE usuario != 'Sistema' GROUP BY usuario ORDER BY total DESC LIMIT 10";
        $result = $conn->query($sql);
        while ($row = $result->fetch_assoc()) {
            $estadisticas['usuarios'][] = $row;
        }
        
        // Estados
        $sql = "SELECT estado, COUNT(*) as total FROM auditoria GROUP BY estado";
        $result = $conn->query($sql);
        while ($row = $result->fetch_assoc()) {
            $estadisticas['estados'][] = $row;
        }
        
    } catch (Exception $e) {
        // Silenciar errores en estadísticas
    }
    
    return $estadisticas;
}

function formatearValoresJSON($json_data) {
    if (empty($json_data)) return '';
    
    $data = json_decode($json_data, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return substr($json_data, 0, 50) . '...';
    }
    
    $formatted = '';
    foreach ($data as $key => $value) {
        if (is_array($value)) {
            $value = json_encode($value);
        }
        $formatted .= "<strong>$key:</strong> " . htmlspecialchars(substr(strval($value), 0, 100)) . "<br>";
    }
    
    return $formatted;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auditoría - Chocó Ecotur</title>
    <link href="../public/css/panel_admin.css" rel="stylesheet">
    <link href="../public/css/panel_admin_auditoria.css" rel="stylesheet">
    <script src="https://unpkg.com/boxicons@2.1.4/dist/boxicons.js"></script>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-header">Admin Chocó Ecotur</div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="panel_admin_resumen.php"><box-icon name='analyse' type='solid'></box-icon><span>Resumen</span></a></li>
                <li><a href="panel_admin.php"><box-icon type='solid' name='dashboard'></box-icon><span>Dashboard</span></a></li>
                <li><a href="panel_admin_operadores.php"><box-icon name='user-check' type='solid'></box-icon><span>Operadores</span></a></li>
                <li><a href="panel_admin_servicios.php"><box-icon name='briefcase-alt-2' type='solid'></box-icon><span>Servicios</span></a></li>
                <li><a href="panel_admin_auditoria.php" class="active"><box-icon name='archive' type='solid'></box-icon><span>Auditoría</span></a></li>
                <li><a href="panel_admin_config.php"><box-icon name='cog' type='solid'></box-icon><span>Configuración</span></a></li>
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
            <h1>Auditoría del Sistema</h1>
            <div class="user-profile">
                <div class="user-info">
                    <div class="name"><?= $nombre_admin ?></div>
                    <div class="role">Administrador</div>
                </div>
                <div class="user-avatar"><?= $inicial_admin ?></div>
            </div>
        </header>

        <section class="auditoria-section">
            <div class="auditoria-card">
                <!-- Resumen de Estadísticas -->
                <div class="resumen-estadisticas">
                    <div class="tarjeta-estadistica">
                        <h3>Total Registros</h3>
                        <div class="valor"><?= count($registros_auditoria) ?></div>
                    </div>
                    <div class="tarjeta-estadistica">
                        <h3>Acciones Hoy</h3>
                        <div class="valor"><?= count(array_filter($registros_auditoria, function($r) { 
                            return date('Y-m-d') == date('Y-m-d', strtotime($r['fecha_registro'])); 
                        })) ?></div>
                    </div>
                    <div class="tarjeta-estadistica">
                        <h3>Errores</h3>
                        <div class="valor"><?= count(array_filter($registros_auditoria, function($r) { 
                            return $r['estado'] === 'ERROR'; 
                        })) ?></div>
                    </div>
                </div>

                <!-- Filtros Avanzados -->
                <div class="filtros-avanzados">
                    <h3><box-icon name='filter-alt'></box-icon> Filtros de Auditoría</h3>
                    <form method="GET" class="filtros">
                        <div class="fila-filtros">
                            <div class="filtro-grupo">
                                <label for="fecha">Fecha específica</label>
                                <input type="date" id="fecha" name="fecha" value="<?= htmlspecialchars($filtro_fecha) ?>">
                            </div>
                            
                            <div class="filtro-grupo">
                                <label for="accion">Acción</label>
                                <select id="accion" name="accion">
                                    <option value="">Todas las acciones</option>
                                    <?php foreach ($estadisticas['acciones'] as $accion): ?>
                                        <option value="<?= $accion['accion'] ?>" <?= $filtro_accion == $accion['accion'] ? 'selected' : '' ?>>
                                            <?= $accion['accion'] ?> (<?= $accion['total'] ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="filtro-grupo">
                                <label for="tabla">Tabla afectada</label>
                                <select id="tabla" name="tabla">
                                    <option value="">Todas las tablas</option>
                                    <?php foreach ($estadisticas['tablas'] as $tabla): ?>
                                        <option value="<?= $tabla['tabla_afectada'] ?>" <?= $filtro_tabla == $tabla['tabla_afectada'] ? 'selected' : '' ?>>
                                            <?= $tabla['tabla_afectada'] ?> (<?= $tabla['total'] ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="filtro-grupo">
                                <label for="estado">Estado</label>
                                <select id="estado" name="estado">
                                    <option value="">Todos los estados</option>
                                    <?php foreach ($estadisticas['estados'] as $estado): ?>
                                        <option value="<?= $estado['estado'] ?>" <?= $filtro_estado == $estado['estado'] ? 'selected' : '' ?>>
                                            <?= $estado['estado'] ?> (<?= $estado['total'] ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="filtro-grupo">
                                <label for="usuario">Usuario</label>
                                <input type="text" id="usuario" name="usuario" placeholder="Buscar usuario..." value="<?= htmlspecialchars($filtro_usuario) ?>">
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 10px; margin-top: 15px;">
                            <button type="submit" class="btn-filtrar">
                                <box-icon name='search'></box-icon> Aplicar Filtros
                            </button>
                            <?php if ($filtro_fecha || $filtro_accion || $filtro_tabla || $filtro_usuario || $filtro_estado): ?>
                                <a href="panel_admin_auditoria.php" class="btn-limpiar">
                                    <box-icon name='x'></box-icon> Limpiar Filtros
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <div class="card-header">
                    <h2>
                        <box-icon name='history'></box-icon>
                        Registros de Auditoría
                        <?php if ($filtro_fecha || $filtro_accion || $filtro_tabla || $filtro_usuario || $filtro_estado): ?>
                            <small style="font-size: 0.9rem; color: var(--color-texto-secundario);">
                                (Filtrados)
                            </small>
                        <?php endif; ?>
                    </h2>
                </div>

                <?php if (isset($error_auditoria)): ?>
                    <div class="alert error">
                        <box-icon name='error-circle'></box-icon>
                        <?= $error_auditoria ?>
                    </div>
                <?php endif; ?>

                <div class="table-wrapper">
                    <table class="auditoria-table">
                        <thead>
                            <tr>
                                <th>Fecha y Hora</th>
                                <th>Usuario</th>
                                <th>Acción</th>
                                <th>Tabla</th>
                                <th>Registro ID</th>
                                <th>Descripción</th>
                                <th>Estado</th>
                                <th>Cambios</th>
                                <th>IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($registros_auditoria)): ?>
                                <tr>
                                    <td colspan="9" class="no-registros">
                                        <box-icon name='info-circle' size="lg"></box-icon><br>
                                        No se encontraron registros de auditoría para los filtros seleccionados.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($registros_auditoria as $registro): ?>
                                    <tr>
                                        <td><?= date('d/m/Y H:i', strtotime($registro['fecha_registro'])) ?></td>
                                        <td>
                                            <div class="usuario">
                                                <div class="usuario-avatar">
                                                    <?= strtoupper(substr($registro['usuario'] ?? 'S', 0, 1)) ?>
                                                </div>
                                                <div>
                                                    <?= htmlspecialchars($registro['usuario'] ?? 'Sistema') ?>
                                                    <?php if ($registro['tipo_usuario']): ?>
                                                        <br><small style="color: var(--color-texto-secundario);"><?= $registro['tipo_usuario'] ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="accion accion-<?= strtolower($registro['accion']) ?>">
                                                <?= htmlspecialchars($registro['accion']) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($registro['tabla_afectada']) ?></td>
                                        <td><?= $registro['id_registro'] ? htmlspecialchars($registro['id_registro']) : 'N/A' ?></td>
                                        <td><?= htmlspecialchars($registro['descripcion']) ?></td>
                                        <td>
                                            <span class="estado estado-<?= strtolower($registro['estado']) ?>">
                                                <?= htmlspecialchars($registro['estado']) ?>
                                            </span>
                                            <?php if ($registro['detalles_error']): ?>
                                                <div class="detalles-error" title="<?= htmlspecialchars($registro['detalles_error']) ?>">
                                                    <?= substr(htmlspecialchars($registro['detalles_error']), 0, 50) ?>...
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="valores-cambios">
                                            <?php if ($registro['valores_anteriores'] || $registro['valores_nuevos']): ?>
                                                <?php if ($registro['valores_anteriores']): ?>
                                                    <strong>Antes:</strong><br>
                                                    <?= formatearValoresJSON($registro['valores_anteriores']) ?>
                                                <?php endif; ?>
                                                <?php if ($registro['valores_nuevos']): ?>
                                                    <strong>Después:</strong><br>
                                                    <?= formatearValoresJSON($registro['valores_nuevos']) ?>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <em>Sin cambios</em>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($registro['ip_address'] ?? 'N/A') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Información adicional -->
                <div style="text-align: center; color: var(--color-texto-secundario); font-size: 0.9rem; margin-top: 20px;">
                    <box-icon name='info-circle'></box-icon>
                    Mostrando los últimos <?= count($registros_auditoria) ?> registros de auditoría
                    <?php if ($filtro_fecha || $filtro_accion || $filtro_tabla || $filtro_usuario || $filtro_estado): ?>
                        (filtrados)
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </main>

    <script>
        // Auto-submit al cambiar algunos filtros
        document.addEventListener('DOMContentLoaded', function() {
            const filtrosAuto = document.querySelectorAll('#accion, #tabla, #estado');
            filtrosAuto.forEach(select => {
                select.addEventListener('change', function() {
                    this.form.submit();
                });
            });
        });
    </script>
</body>
</html>