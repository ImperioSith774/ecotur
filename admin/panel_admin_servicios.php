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
    <style>
        /* Estilos específicos para la vista de servicios */
        .servicios-card {
            background-color: var(--color-superficie);
            border-radius: var(--radio-bordes);
            box-shadow: var(--sombra-suave);
            padding: 25px;
            margin-top: 20px;
        }
        
        .filtros-container {
            background: var(--color-fondo);
            padding: 20px;
            border-radius: var(--radio-bordes);
            margin-bottom: 25px;
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: end;
        }
        
        .filtro-grupo {
            flex: 1;
            min-width: 200px;
        }
        
        .filtro-grupo label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--color-texto-principal);
            font-size: 0.9rem;
        }
        
        .filtro-grupo input, .filtro-grupo select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--color-borde);
            border-radius: 8px;
            font-size: 0.9rem;
            background: var(--color-superficie);
            transition: all 0.3s ease;
        }
        
        .filtro-grupo input:focus, .filtro-grupo select:focus {
            outline: none;
            border-color: var(--color-primario);
            box-shadow: 0 0 0 2px rgba(44, 120, 115, 0.1);
        }
        
        .btn-filtrar {
            background: linear-gradient(135deg, var(--color-primario) 0%, var(--color-secundario) 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }
        
        .btn-filtrar:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(44, 120, 115, 0.3);
        }
        
        .btn-limpiar {
            background: var(--color-texto-secundario);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            font-size: 0.9rem;
        }
        
        .btn-limpiar:hover {
            background: var(--color-texto-principal);
            transform: translateY(-2px);
        }
        
        /* Estilos para las imágenes */
        .img-servicio, .img-operador {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid var(--color-borde);
        }
        
        .sin-imagen {
            width: 60px;
            height: 60px;
            background: var(--color-fondo);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--color-texto-secundario);
            font-size: 0.8rem;
            text-align: center;
            border: 1px dashed var(--color-borde);
        }
        
        /* Estilos para los botones de acción */
        .acciones {
            display: flex;
            gap: 8px;
        }
        
        .btn-ver {
            background-color: var(--color-exito);
            color: white;
            padding: 6px 12px;
            text-decoration: none;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-ver:hover {
            opacity: 0.8;
            transform: translateY(-2px);
        }
        
        .btn-eliminar {
            background-color: var(--color-error);
            color: white;
            padding: 6px 12px;
            text-decoration: none;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-eliminar:hover {
            opacity: 0.8;
            transform: translateY(-2px);
        }
        
        /* Estilos para el mensaje de no resultados */
        .no-resultados {
            text-align: center;
            padding: 40px;
            color: var(--color-texto-secundario);
            font-style: italic;
        }
        
        /* Mejoras para la tabla */
        .servicios-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .servicios-table th, .servicios-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid var(--color-borde);
            color: var(--color-texto-secundario);
            font-size: 0.9rem;
        }
        
        .servicios-table th {
            font-weight: 600;
            color: var(--color-texto-principal);
            background: var(--color-fondo);
        }
        
        .servicios-table tr:hover {
            background-color: rgba(44, 120, 115, 0.03);
        }
        
        .descripcion-celda {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            cursor: help;
        }
        
        /* Responsive */
        @media (max-width: 1200px) {
            .table-wrapper {
                overflow-x: auto;
            }
            
            .servicios-table {
                min-width: 1000px;
            }
        }
        
        @media (max-width: 768px) {
            .filtros-container {
                flex-direction: column;
            }
            
            .filtro-grupo {
                width: 100%;
            }
            
            .acciones {
                flex-direction: column;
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
                <li><a href="#">
                    <box-icon name='cog' type='solid'></box-icon>
                    <span>Configuración</span>
                </a></li>
            </ul>
        </nav>
        <div class="sidebar-footer">
            <a href="../api/logout_admin.php">
                <box-icon name='log-out' type='solid'></box-icon>
                <span>Cerrar Sesión</span>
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
                                    <a href="../ver_servicio.php?id=<?= $s['id_servicio'] ?>" class="btn-ver">Ver</a>
                                    <a href="../api/eliminar_servicio.php?id=<?= $s['id_servicio'] ?>" class="btn-eliminar" onclick="return confirm('¿Está seguro de que desea eliminar este servicio? Esta acción no se puede deshacer.')">Eliminar</a>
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

    <script>
        // Mejorar la experiencia de usuario con JavaScript
        document.addEventListener('DOMContentLoaded', function() {
            // Confirmación mejorada para eliminar
            const deleteButtons = document.querySelectorAll('.btn-eliminar');
            deleteButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    if (!confirm('¿Está seguro de que desea eliminar este servicio? Esta acción no se puede deshacer.')) {
                        e.preventDefault();
                    }
                });
            });
            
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