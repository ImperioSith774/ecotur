<?php
// (El código PHP de la sesión sigue igual)
session_start();
$error_login = $_SESSION['error_login'] ?? null;
$error_registro = $_SESSION['error_registro'] ?? null;
$exito_registro = $_SESSION['exito_registro'] ?? null;
unset($_SESSION['error_login'], $_SESSION['error_registro'], $_SESSION['exito_registro']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso / Registro - Chocó Ecotur</title>
    <script src="https://unpkg.com/boxicons@2.1.4/dist/boxicons.js"></script>
    <link href="../public/css/auth_operador.css" rel="stylesheet">

</head>
<body>
    <div class="container">
        <div class="curved-shape"></div>
        <div class="curved-shape2"></div>
        
        <div class="form-box Login">
            <h2 class="animation" style="--D:0; --S:21">Login</h2>
            <?php if ($error_login): ?><div class="message-box error animation" style="--D:1; --S:22"><?= htmlspecialchars($error_login) ?></div><?php endif; ?>
            <?php if ($exito_registro): ?><div class="message-box success animation" style="--D:1; --S:22"><?= htmlspecialchars($exito_registro) ?></div><?php endif; ?>

            <form action="../api/procesar_login_admin.php" method="POST">
                <div class="input-box animation" style="--D:1; --S:22">
                    <input type="email" name="email" required>
                    <label>Email</label>
                    <box-icon name='envelope' type='solid' color="gray"></box-icon>
                </div>
                <div class="input-box animation" style="--D:2; --S:23">
                    <input type="password" name="contrasena" required>
                    <label>Contraseña</label>
                    <box-icon name='lock-alt' type='solid' color="gray"></box-icon>
                </div>
                <div class="animation" style="--D:3; --S:24"><button class="btn" type="submit">Login</button></div>
            </form>
        </div>
        <div class="info-content Login">
            <h2 class="animation" style="--D:0; --S:20">¡Bienvenido!</h2>
            <p class="animation" style="--D:1; --S:21">Accede a tu panel de administrador para gestionar el sistema.</p>
        </div>
    </div>

    <script>
        const container = document.querySelector('.container');
        const LoginLink = document.querySelector('.SignInLink');
        LoginLink.addEventListener('click', (e) => { e.preventDefault(); container.classList.remove('active'); });
        <?php if ($error_registro) { echo "container.classList.add('active');"; } ?>
    </script>
</body>
</html>