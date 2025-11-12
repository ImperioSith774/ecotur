<?php
session_start();
require_once '../components/query.php';

if (!isset($_SESSION['id_admin']) || $_SESSION['rol_admin'] !== 'Admin') {
    header("Location: ../auth_admin.php");
    exit;
}

$sql = "SELECT * from v_servicios_publicos";
$conn = new Query();
$result = $conn->query($sql)->fetchAll();

?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Servicios registrados</title>
<link href="../public/css/panel_admin.css" rel = "stylesheet">
<style>
:root {
    --color-primario: #2c7873;
    --color-secundario: #00a878;
    --color-acento: #52b788;
    --color-fondo: #f8f9fa;
    --color-superficie: #ffffff;
    --color-texto-principal: #2d3436;
    --color-texto-secundario: #636e72;
    --color-borde: #e9ecef;
    --color-exito: #27ae60;
    --color-error: #e74c3c;
    --sombra-suave: 0 4px 20px rgba(44, 120, 115, 0.08);
    --radio-bordes: 15px;
}

body {
    font-family: 'Segoe UI', sans-serif;
    background-color: var(--color-fondo);
    color: var(--color-texto-principal);
    margin: 0;
    padding: 0;
}

.container {
    max-width: 1300px;
    margin: 40px auto;
    background: var(--color-superficie);
    box-shadow: var(--sombra-suave);
    border-radius: var(--radio-bordes);
    padding: 30px;
}

h1 {
    text-align: center;
    color: var(--color-primario);
    margin-bottom: 25px;
}

table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}

th, td {
    text-align: left;
    padding: 10px;
    border-bottom: 1px solid var(--color-borde);
    vertical-align: middle;
}

th {
    background-color: var(--color-primario);
    color: #fff;
}

tr:hover {
    background-color: #f1fdfb;
}

.img-servicio, .img-operador {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: var(--radio-bordes);
    border: 1px solid var(--color-borde);
}

.acciones a {
    display: inline-block;
    margin-right: 6px;
    padding: 5px 10px;
    border-radius: 10px;
    color: #fff;
    text-decoration: none;
    font-size: 13px;
}

.btn-ver {
    background-color: var(--color-secundario);
}

.btn-eliminar {
    background-color: var(--color-error);
}

.btn-ver:hover {
    background-color: #01996b;
}

.btn-eliminar:hover {
    background-color: #c0392b;
}
</style>
</head>
<body>
<div class="container">
    <h1>Servicios registrados</h1>
    <table>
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
            <?php while ($s = $result): ?>
            <tr>
                <td><?= $s['id_servicio'] ?></td>
                <td><img src="<?= htmlspecialchars($s['foto_portada_url']) ?>" alt="foto servicio" class="img-servicio"></td>
                <td><?= htmlspecialchars($s['titulo_servicio']) ?></td>
                <td><?= substr(htmlspecialchars($s['descripcion_detallada']), 0, 60) ?>...</td>
                <td><?= htmlspecialchars($s['tipo_actividad']) ?></td>
                <td><?= htmlspecialchars($s['municipio']) ?></td>
                <td>$<?= number_format($s['precio_estimado'], 0, ',', '.') ?></td>
                <td><?= htmlspecialchars($s['nombre_operador']) ?></td>
                <td><img src="<?= htmlspecialchars($s['foto_operador']) ?>" alt="foto operador" class="img-operador"></td>
                <td><?= date("d/m/Y", strtotime($s['created_at'])) ?></td>
                <td class="acciones">
                    <a href="../ver_servicio.php?id=<?= $s['id_servicio'] ?>" class="btn-ver">Ver</a>
                    <a href="../api/eliminar_servicio.php?id=<?= $s['id_servicio'] ?>" class="btn-eliminar" onclick="return confirm('¿Eliminar este servicio?')">Eliminar</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
</body>
</html>
