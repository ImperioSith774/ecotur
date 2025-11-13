<?php
session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] !== 'Operador') {
    header("Location: auth_operador.php");
    exit;
}

require_once __DIR__ . '/components/query.php';

$id_usuario_logueado = $_SESSION['id_usuario'];
$nombre_operador = htmlspecialchars($_SESSION['nombre_usuario']);
$inicial_operador = strtoupper(substr($nombre_operador, 0, 1));
$sql = new Query();

$datos_operador = [];
try {
    $datos_operador = $sql->query("SELECT * FROM V_Resumen_Operador WHERE id_usuario = :id", [":id" => $id_usuario_logueado])->fetch();
    
    if (!$datos_operador) {
         die("Error: Perfil no encontrado.");
    }
    
    $_SESSION['id_perfil_operador'] = $datos_operador['id_perfil'];

} catch (PDOException $e) {
    die("Error crítico al cargar datos: " . $e->getMessage());
}

// 2. Revisar si hay mensajes de sesión (enviados por el procesador)
$error_form = $_SESSION['error_config'] ?? null;
$exito_form = $_SESSION['exito_config'] ?? null;
unset($_SESSION['error_config'], $_SESSION['exito_config']);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración - Chocó Ecotur</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/boxicons@2.1.4/dist/boxicons.js"></script>
    <link href="public/css/panel_operador.css" rel="stylesheet">
    <link href="public/css/panel_operador_config.css" rel="stylesheet">
</head>

<body>
    <aside class="sidebar">
        <div class="sidebar-header">Chocó Ecotur</div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="panel_operador.php"><box-icon type='solid' name='dashboard'></box-icon><span>Dashboard</span></a></li>
                <li><a href="mis_servicios.php"><box-icon name='briefcase-alt-2' type='solid'></box-icon><span>Mis Servicios</span></a></li>
                <li><a href="panel_operador_mensajes.php"><box-icon name='message-square-dots' type='solid'></box-icon><span>Mensajes</span></a></li>
                <li><a href="panel_operador_programacion.php"><box-icon name='calendar' type='solid'></box-icon><span>Programación</span></a></li>
                <li><a href="panel_operador_config.php" class="active"><box-icon name='cog' type='solid'></box-icon><span>Configuración</span></a></li>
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
            <h1>Configuración</h1>
            <div class="user-profile">
                <div class="user-info">
                    <div class="name"><?= $nombre_operador ?></div>
                    <div class="role">Operador Turístico</div>
                </div>
                <div class="user-avatar"><?= $inicial_operador ?></div>
            </div>
        </header>

        <?php if ($error_form): ?>
            <div class="alert-box alert-error" style="margin-bottom: 20px;"><?= htmlspecialchars($error_form) ?></div>
        <?php endif; ?>
        <?php if ($exito_form): ?>
            <div class="alert-box alert-success" style="margin-bottom: 20px;"><?= htmlspecialchars($exito_form) ?></div>
        <?php endif; ?>

        <div class="config-grid">
            
            <section class="config-card full-width">
                <div class="card-header">
                    <h2>1. Perfil Público (Marketing)</h2>
                    <p>Información que los turistas verán en la página de detalles de tu servicio.</p>
                </div>
                <form action="api/config_operador.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="accion" value="actualizar_perfil">

                    <div class="form-grid">
                        <div class="input-group">
                            <label>Municipio Base</label>
                            <input type="text" name="municipio" value="<?= htmlspecialchars($datos_operador['municipio'] ?? '') ?>" required>
                        </div>
                        <div class="input-group">
                            <label>Teléfono Público</label>
                            <input type="tel" name="telefono_contacto" value="<?= htmlspecialchars($datos_operador['telefono_contacto'] ?? '') ?>" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <label>Biografía / Descripción</label>
                        <textarea name="descripcion_bio" rows="5" placeholder="Habla sobre tu experiencia..." required><?= htmlspecialchars($datos_operador['descripcion_bio'] ?? '') ?></textarea>
                    </div>
                    
                    <div class="input-group file-upload">
                        <label>Foto de Perfil / Logo</label>
                        <input type="file" name="foto_perfil" accept="image/*">
                        <small>Actual: <?= htmlspecialchars($datos_operador['foto_url'] ?? 'Ninguna') ?></small>
                    </div>

                    <button type="submit" class="btn-submit">Guardar Perfil Público</button>
                </form>
            </section>
            
            <section class="config-card">
                <div class="card-header">
                    <h2>2. Datos Privados de la Cuenta</h2>
                    <p>Tu información de usuario.</p>
                </div>
                <form action="api/config_operador.php" method="POST">
                    <input type="hidden" name="accion" value="actualizar_usuario">

                    <div class="input-group">
                        <label>Nombre Completo (Legal)</label>
                        <input type="text" name="nombre_completo" value="<?= htmlspecialchars($datos_operador['nombre_completo'] ?? '') ?>" required>
                    </div>
                    
                    <div class="input-group">
                        <label>Email de Inicio de Sesión</label>
                        <input type="email" value="<?= htmlspecialchars($datos_operador['email'] ?? '') ?>" readonly style="background: #eee;">
                        <small>El email no se puede cambiar.</small>
                    </div>

                    <button type="submit" class="btn-submit">Guardar Datos</button>
                </form>
            </section>

            <section class="config-card">
                <div class="card-header">
                    <h2>3. Cambiar Contraseña</h2>
                </div>
                <form action="api/config_operador.php" method="POST">
                    <input type="hidden" name="accion" value="cambiar_password">
                    
                    <div class="input-group">
                        <label>Contraseña Actual</label>
                        <input type="password" name="contrasena_actual" required>
                    </div>
                    
                    <div class="input-group">
                        <label>Contraseña Nueva (Mín. 8)</label>
                        <input type="password" name="contrasena_nueva" required minlength="8">
                    </div>
                    
                    <div class="input-group">
                        <label>Confirmar Contraseña Nueva</label>
                        <input type="password" name="contrasena_confirmar" required>
                    </div>

                    <button type="submit" class="btn-submit btn-seguridad">Cambiar Contraseña</button>
                </form>
            </section>  
        </div>
    </main>

    <script>
        
    </script>
</body>
</html>