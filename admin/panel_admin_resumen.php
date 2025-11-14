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
    
    // Obtener estadísticas para los filtros y gráficas
    $estadisticas = obtenerEstadisticasAuditoria($conn);
    $datos_graficas = obtenerDatosParaGraficas($conn);
    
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

function obtenerDatosParaGraficas($conn) {
    $datos = [];
    
    try {
        // Actividad por día (últimos 30 días)
        $sql = "SELECT DATE(fecha_registro) as fecha, COUNT(*) as total 
                FROM auditoria 
                WHERE fecha_registro >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                GROUP BY DATE(fecha_registro) 
                ORDER BY fecha";
        $result = $conn->query($sql);
        $datos['actividad_diaria'] = [];
        while ($row = $result->fetch_assoc()) {
            $datos['actividad_diaria'][] = $row;
        }
        
        // Distribución de acciones (para gráfico de torta)
        $sql = "SELECT accion, COUNT(*) as total FROM auditoria GROUP BY accion ORDER BY total DESC";
        $result = $conn->query($sql);
        $datos['distribucion_acciones'] = [];
        while ($row = $result->fetch_assoc()) {
            $datos['distribucion_acciones'][] = $row;
        }
        
        // Tablas más auditadas (para gráfico de barras)
        $sql = "SELECT tabla_afectada, COUNT(*) as total 
                FROM auditoria 
                GROUP BY tabla_afectada 
                ORDER BY total DESC 
                LIMIT 8";
        $result = $conn->query($sql);
        $datos['tablas_auditadas'] = [];
        while ($row = $result->fetch_assoc()) {
            $datos['tablas_auditadas'][] = $row;
        }
        
        // Usuarios más activos (para gráfico horizontal)
        $sql = "SELECT usuario, COUNT(*) as total 
                FROM auditoria 
                WHERE usuario != 'Sistema' 
                GROUP BY usuario 
                ORDER BY total DESC 
                LIMIT 8";
        $result = $conn->query($sql);
        $datos['usuarios_activos'] = [];
        while ($row = $result->fetch_assoc()) {
            $datos['usuarios_activos'][] = $row;
        }
        
        // Estados de operación
        $sql = "SELECT estado, COUNT(*) as total FROM auditoria GROUP BY estado";
        $result = $conn->query($sql);
        $datos['estados_operacion'] = [];
        while ($row = $result->fetch_assoc()) {
            $datos['estados_operacion'][] = $row;
        }
        
    } catch (Exception $e) {
        // Silenciar errores en datos para gráficas
    }
    
    return $datos;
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
    <link href="../public/css/panel_admin_resumen.css" rel="stylesheet">
    <link href="../public/css/panel_admin_auditoria.css" rel="stylesheet">
    <script src="https://unpkg.com/boxicons@2.1.4/dist/boxicons.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-header">Admin Chocó Ecotur</div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="panel_admin_resumen.php" class="active"><box-icon name='analyse' type='solid'></box-icon><span>Resumen</span></a></li>
                <li><a href="panel_admin.php"><box-icon type='solid' name='dashboard'></box-icon><span>Dashboard</span></a></li>
                <li><a href="panel_admin_operadores.php"><box-icon name='user-check' type='solid'></box-icon><span>Operadores</span></a></li>
                <li><a href="panel_admin_servicios.php"><box-icon name='briefcase-alt-2' type='solid'></box-icon><span>Servicios</span></a></li>
                <li><a href="panel_admin_auditoria.php"><box-icon name='archive' type='solid'></box-icon><span>Auditoría</span></a></li>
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

                <!-- Dashboard de Gráficas -->
                <div class="dashboard-graficas">
                    <h2><box-icon name='bar-chart-alt-2'></box-icon> Estadísticas de Auditoría</h2>
                    
                    <div class="grid-graficas">
                        <!-- Gráfica 1: Actividad por día -->
                        <div class="grafica-container">
                            <div class="grafica-header">
                                <h3>Actividad por Día (Últimos 30 días)</h3>
                            </div>
                            <div class="grafica-content">
                                <canvas id="graficaActividad"></canvas>
                            </div>
                        </div>
                        
                        <!-- Gráfica 2: Distribución de acciones -->
                        <div class="grafica-container">
                            <div class="grafica-header">
                                <h3>Distribución de Acciones</h3>
                            </div>
                            <div class="grafica-content">
                                <canvas id="graficaAcciones"></canvas>
                            </div>
                        </div>
                        
                        <!-- Gráfica 3: Tablas más auditadas -->
                        <div class="grafica-container">
                            <div class="grafica-header">
                                <h3>Tablas Más Auditadas</h3>
                            </div>
                            <div class="grafica-content">
                                <canvas id="graficaTablas"></canvas>
                            </div>
                        </div>
                        
                        <!-- Gráfica 4: Usuarios más activos -->
                        <div class="grafica-container">
                            <div class="grafica-header">
                                <h3>Usuarios Más Activos</h3>
                            </div>
                            <div class="grafica-content">
                                <canvas id="graficaUsuarios"></canvas>
                            </div>
                        </div>
                        
                        <!-- Gráfica 5: Estados de operación -->
                        <div class="grafica-container">
                            <div class="grafica-header">
                                <h3>Estados de Operación</h3>
                            </div>
                            <div class="grafica-content">
                                <canvas id="graficaEstados"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <script>
        // Datos para las gráficas (convertidos desde PHP)
        const datosGraficas = {
            actividadDiaria: <?= json_encode($datos_graficas['actividad_diaria'] ?? []) ?>,
            distribucionAcciones: <?= json_encode($datos_graficas['distribucion_acciones'] ?? []) ?>,
            tablasAuditadas: <?= json_encode($datos_graficas['tablas_auditadas'] ?? []) ?>,
            usuariosActivos: <?= json_encode($datos_graficas['usuarios_activos'] ?? []) ?>,
            estadosOperacion: <?= json_encode($datos_graficas['estados_operacion'] ?? []) ?>
        };

        // Colores para las gráficas
        const colores = [
            '#3498db', '#2ecc71', '#e74c3c', '#f39c12', '#9b59b6',
            '#1abc9c', '#d35400', '#34495e', '#7f8c8d', '#27ae60'
        ];

        // Función para generar colores aleatorios
        function generarColores(cantidad) {
            let coloresGenerados = [];
            for (let i = 0; i < cantidad; i++) {
                coloresGenerados.push(colores[i % colores.length]);
            }
            return coloresGenerados;
        }

        // Inicializar gráficas cuando el DOM esté listo
        document.addEventListener('DOMContentLoaded', function() {
            // Gráfica 1: Actividad por día (Línea)
            if (datosGraficas.actividadDiaria.length > 0) {
                const ctxActividad = document.getElementById('graficaActividad').getContext('2d');
                new Chart(ctxActividad, {
                    type: 'line',
                    data: {
                        labels: datosGraficas.actividadDiaria.map(item => item.fecha),
                        datasets: [{
                            label: 'Registros de Auditoría',
                            data: datosGraficas.actividadDiaria.map(item => item.total),
                            borderColor: '#3498db',
                            backgroundColor: 'rgba(52, 152, 219, 0.1)',
                            borderWidth: 2,
                            tension: 0.3,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    stepSize: 1
                                }
                            }
                        }
                    }
                });
            }

            // Gráfica 2: Distribución de acciones (Torta)
            if (datosGraficas.distribucionAcciones.length > 0) {
                const ctxAcciones = document.getElementById('graficaAcciones').getContext('2d');
                new Chart(ctxAcciones, {
                    type: 'pie',
                    data: {
                        labels: datosGraficas.distribucionAcciones.map(item => item.accion),
                        datasets: [{
                            data: datosGraficas.distribucionAcciones.map(item => item.total),
                            backgroundColor: generarColores(datosGraficas.distribucionAcciones.length)
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'right'
                            }
                        }
                    }
                });
            }

            // Gráfica 3: Tablas más auditadas (Barras)
            if (datosGraficas.tablasAuditadas.length > 0) {
                const ctxTablas = document.getElementById('graficaTablas').getContext('2d');
                new Chart(ctxTablas, {
                    type: 'bar',
                    data: {
                        labels: datosGraficas.tablasAuditadas.map(item => item.tabla_afectada),
                        datasets: [{
                            label: 'Registros',
                            data: datosGraficas.tablasAuditadas.map(item => item.total),
                            backgroundColor: '#2ecc71'
                        }]
                    },
                    options: {
                        responsive: true,
                        indexAxis: 'y',
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }

            // Gráfica 4: Usuarios más activos (Barras horizontales)
            if (datosGraficas.usuariosActivos.length > 0) {
                const ctxUsuarios = document.getElementById('graficaUsuarios').getContext('2d');
                new Chart(ctxUsuarios, {
                    type: 'bar',
                    data: {
                        labels: datosGraficas.usuariosActivos.map(item => item.usuario),
                        datasets: [{
                            label: 'Acciones',
                            data: datosGraficas.usuariosActivos.map(item => item.total),
                            backgroundColor: '#9b59b6'
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }

            // Gráfica 5: Estados de operación (Torta)
            if (datosGraficas.estadosOperacion.length > 0) {
                const ctxEstados = document.getElementById('graficaEstados').getContext('2d');
                new Chart(ctxEstados, {
                    type: 'doughnut',
                    data: {
                        labels: datosGraficas.estadosOperacion.map(item => item.estado),
                        datasets: [{
                            data: datosGraficas.estadosOperacion.map(item => item.total),
                            backgroundColor: generarColores(datosGraficas.estadosOperacion.length)
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'right'
                            }
                        }
                    }
                });
            }
        });

        // Auto-submit al cambiar algunos filtros
        const filtrosAuto = document.querySelectorAll('#accion, #tabla, #estado');
        filtrosAuto.forEach(select => {
            select.addEventListener('change', function() {
                this.form.submit();
            });
        });
    </script>
</body>
</html>