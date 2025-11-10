<?php
session_start();
// Revisar si existe un mensaje de error
$error_login = $_SESSION['error_admin_login'] ?? null;
unset($_SESSION['error_admin_login']); // Borrar el mensaje
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso de Administrador - Chocó Ecotur</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/boxicons@2.1.4/dist/boxicons.js"></script>
    <link href="../public/css/auth_admin.css" rel="stylesheet">
</head>
<body>
    <div class="login-container">
        <h2 class="login-header">Panel de Control</h2>
        <p class="login-subtitulo">Acceso exclusivo para Administradores</p>

        <?php if ($error_login): ?>
            <div class="error-box">
                <?= htmlspecialchars($error_login) ?>
            </div>
        <?php endif; ?>

        <form action="../api/procesar_login_admin.php" method="POST">
            <div class="input-box">
                <input type="email" name="email" placeholder="Email de Administrador" required>
                <box-icon name='envelope' type='solid'></box-icon>
            </div>
            <div class="input-box">
                <input type="password" name="contrasena" placeholder="Contraseña" required>
                <box-icon name='lock-alt' type='solid'></box-icon>
            </div>
            <button type="submit" class="btn-submit">Ingresar</button>
        </form>
    </div>
</body>
</html>