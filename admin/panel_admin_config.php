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
$email_admin = htmlspecialchars($_SESSION['email']);
$inicial_admin = strtoupper(substr($nombre_admin, 0, 1));

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nuevo_nombre = trim($_POST['nombre_admin']);
    $nuevo_email = trim($_POST['email_admin']);
    $nueva_contrasena = trim($_POST['password_admin']);

    if (!empty($nuevo_nombre) && !empty($nuevo_email)) {
        if (!empty($nueva_contrasena)) {
            // Cambiar todo
            $hash = password_hash($nueva_contrasena, PASSWORD_DEFAULT);
            $update = $conn->prepare("UPDATE administradores SET nombre_admin=?, email_admin=?, password_admin=? WHERE id_admin=?");
            $update->bind_param("sssi", $nuevo_nombre, $nuevo_email, $hash, $id_admin);
        } else {
            // Cambiar sin tocar la contraseña
            $update = $conn->prepare("UPDATE administradores SET nombre_admin=?, email_admin=? WHERE id_admin=?");
            $update->bind_param("ssi", $nuevo_nombre, $nuevo_email, $id_admin);
        }

        if ($update->execute()) {
            $_SESSION['nombre_admin'] = $nuevo_nombre;
            $_SESSION['email_admin'] = $nuevo_email;
            $mensaje = "Datos actualizados correctamente.";
        } else {
            $error = "Error al actualizar los datos.";
        }
        $update->close();
    } else {
        $error = "Por favor completa todos los campos requeridos.";
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración - Chocó Ecotur</title>
    <link href="../public/css/panel_admin.css" rel="stylesheet">
    <script src="https://unpkg.com/boxicons@2.1.4/dist/boxicons.js"></script>
    <style>
        .settings-section {
            padding: 20px 0;
        }
        
        .settings-card {
            background-color: var(--color-superficie);
            border-radius: var(--radio-bordes);
            box-shadow: var(--sombra-suave);
            padding: 30px;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .settings-card h2 {
            color: var(--color-texto-principal);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--color-fondo);
            font-size: 1.4rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .settings-card h2 box-icon {
            fill: var(--color-primario);
        }
        
        .settings-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .form-group label {
            font-weight: 500;
            color: var(--color-texto-principal);
            font-size: 0.95rem;
        }
        
        .form-group input {
            padding: 12px 15px;
            border: 1px solid var(--color-borde);
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: var(--color-superficie);
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--color-primario);
            box-shadow: 0 0 0 3px rgba(44, 120, 115, 0.1);
        }
        
        .btn-guardar {
            background: linear-gradient(135deg, var(--color-primario) 0%, var(--color-secundario) 100%);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-guardar:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(44, 120, 115, 0.3);
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert.success {
            background: rgba(39, 174, 96, 0.1);
            color: var(--color-exito);
            border: 1px solid rgba(39, 174, 96, 0.2);
        }
        
        .alert.error {
            background: rgba(231, 76, 60, 0.1);
            color: var(--color-error);
            border: 1px solid rgba(231, 76, 60, 0.2);
        }
        
        .password-note {
            font-size: 0.85rem;
            color: var(--color-texto-secundario);
            font-style: italic;
            margin-top: -5px;
        }
        
        .current-avatar {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
            padding: 15px;
            background: var(--color-fondo);
            border-radius: var(--radio-bordes);
        }
        
        .current-avatar .user-avatar {
            width: 60px;
            height: 60px;
            font-size: 1.5rem;
        }
        
        .avatar-info h3 {
            color: var(--color-texto-principal);
            margin-bottom: 5px;
        }
        
        .avatar-info p {
            color: var(--color-texto-secundario);
            font-size: 0.9rem;
        }

        @media (max-width: 768px) {
            .settings-card {
                padding: 20px;
                margin: 0 10px;
            }
            
            .current-avatar {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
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
                <li><a href="panel_admin_auditoria.php">
                    <box-icon name='archive' type='solid'></box-icon>
                    <span>Auditoría</span>
                </a></li>
                <li><a href="panel_admin_config.php" class="active"><box-icon name='cog' type='solid'></box-icon><span>Configuración</span></a></li>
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
            <h1>Configuración del Administrador</h1>
            <div class="user-profile">
                <div class="user-info">
                    <div class="name"><?= $nombre_admin ?></div>
                    <div class="role">Administrador</div>
                </div>
                <div class="user-avatar"><?= $inicial_admin ?></div>
            </div>
        </header>

        <section class="settings-section">
            <div class="settings-card">
                <h2>
                    <box-icon name='user'></box-icon>
                    Actualizar datos de la cuenta
                </h2>

                <div class="current-avatar">
                    <div class="user-avatar"><?= $inicial_admin ?></div>
                    <div class="avatar-info">
                        <h3><?= $nombre_admin ?></h3>
                        <p><?= $email_admin ?></p>
                    </div>
                </div>

                <?php if (isset($mensaje)): ?>
                    <div class="alert success">
                        <box-icon name='check-circle'></box-icon>
                        <?= $mensaje ?>
                    </div>
                <?php elseif (isset($error)): ?>
                    <div class="alert error">
                        <box-icon name='error-circle'></box-icon>
                        <?= $error ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" class="settings-form">
                    <div class="form-group">
                        <label for="nombre_admin">Nombre</label>
                        <input type="text" id="nombre_admin" name="nombre_admin" value="<?= $nombre_admin ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="email_admin">Correo electrónico</label>
                        <input type="email" id="email_admin" name="email_admin" value="<?= $email_admin ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="password_admin">Nueva contraseña</label>
                        <input type="password" id="password_admin" name="password_admin" placeholder="Deja vacío para no cambiarla">
                        <p class="password-note">Mínimo 6 caracteres. Solo llena este campo si deseas cambiar tu contraseña.</p>
                    </div>

                    <button type="submit" class="btn-guardar">
                        <box-icon name='save'></box-icon>
                        Guardar Cambios
                    </button>
                </form>
            </div>
        </section>
    </main>
</body>
</html>