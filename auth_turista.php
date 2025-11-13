<?php 
require_once 'languages/LanguageManager.php';
session_start(); 
$langManager = LanguageManager::getInstance();
$currentLang = $langManager->getCurrentLanguage();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Turista - Chocó Ecotur</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href='public/css/auth_turista.css' rel='stylesheet'>
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <h1>Chocó Ecotur</h1>
                <h2><?= isset($_GET['registro']) ? 'Registro - Turista' : __('nav_login') . ' - Turista' ?></h2>
                <p><?= isset($_GET['registro']) ? 'Crea tu cuenta para comenzar a reservar' : 'Ingresa para reservar tus experiencias' ?></p>
            </div>

            <?php if (isset($_SESSION['error_login'])): ?>
                <div class="alert alert-error">
                    <i class='bx bx-error-circle'></i>
                    <?= htmlspecialchars($_SESSION['error_login']) ?>
                </div>
                <?php unset($_SESSION['error_login']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error_registro'])): ?>
                <div class="alert alert-error">
                    <i class='bx bx-error-circle'></i>
                    <?= htmlspecialchars($_SESSION['error_registro']) ?>
                </div>
                <?php unset($_SESSION['error_registro']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['mensaje_exito'])): ?>
                <div class="alert alert-success">
                    <i class='bx bx-check-circle'></i>
                    <?= htmlspecialchars($_SESSION['mensaje_exito']) ?>
                </div>
                <?php unset($_SESSION['mensaje_exito']); ?>
            <?php endif; ?>

            <?php if (isset($_GET['registro'])): ?>
                <!-- Formulario de REGISTRO -->
                <form action="api/procesar_registro_turista.php" method="POST" class="login-form">
                    <div class="form-group">
                        <label for="reg_nombre">
                            <i class='bx bx-user'></i>
                            Nombre
                        </label>
                        <input type="text" name="nombre" id="reg_nombre" required placeholder="Tu nombre completo">
                    </div>

                    <div class="form-group">
                        <label for="reg_email">
                            <i class='bx bx-envelope'></i>
                            <?= __('form_email') ?>
                        </label>
                        <input type="email" name="email" id="reg_email" required placeholder="tu@email.com">
                    </div>

                    <div class="form-group">
                        <label for="reg_password">
                            <i class='bx bx-lock-alt'></i>
                            <?= __('form_password') ?>
                        </label>
                        <input type="password" name="contrasena" id="reg_password" required placeholder="••••••••" minlength="6">
                    </div>

                    <button type="submit" class="btn-login">
                        <i class='bx bx-user-plus'></i>
                        Crear Cuenta
                    </button>
                </form>

                <div class="login-footer">
                    <p>¿Ya tienes cuenta? <a href="auth_turista.php">Inicia sesión aquí</a></p>
                    <p><a href="index.php">Volver al inicio</a></p>
                </div>

            <?php else: ?>
                <form action="api/procesar_login_turista.php" method="POST" class="login-form">
                    <div class="form-group">
                        <label for="email">
                            <i class='bx bx-envelope'></i>
                            <?= __('form_email') ?>
                        </label>
                        <input type="email" name="email" id="email" required placeholder="tu@email.com">
                    </div>

                    <div class="form-group">
                        <label for="password">
                            <i class='bx bx-lock-alt'></i>
                            <?= __('form_password') ?>
                        </label>
                        <input type="password" name="contrasena" id="password" required placeholder="••••••••">
                    </div>

                    <button type="submit" class="btn-login">
                        <i class='bx bx-log-in'></i>
                        <?= __('nav_login') ?>
                    </button>
                </form>

                <div class="login-footer">
                    <p>¿No tienes cuenta? <a href="auth_turista.php?registro=1">Regístrate aquí</a></p>
                    <p><a href="index.php">Volver al inicio</a></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>