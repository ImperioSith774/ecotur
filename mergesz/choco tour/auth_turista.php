<?php
// 1. Iniciar la sesión para poder recibir mensajes
session_start();

// 2. Revisar si hay mensajes de error o éxito
$error_login = $_SESSION['error_login_turista'] ?? null;
$error_registro = $_SESSION['error_registro_turista'] ?? null;
$exito_registro = $_SESSION['exito_registro_turista'] ?? null;

// 3. Limpiar los mensajes
unset($_SESSION['error_login_turista'], $_SESSION['error_registro_turista'], $_SESSION['exito_registro_turista']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso de Turista - Chocó Ecotur</title>
    <script src="https://unpkg.com/boxicons@2.1.4/dist/boxicons.js"></script>
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body{ display: flex; justify-content: center; align-items: center; min-height: 100vh; background: #25252b; }
        .container{ position: relative; width: 750px; height: 520px; border: 2px solid #e46033; box-shadow: 0 0 25px #e46033; overflow: hidden; border-radius: 10px; }
        .container .form-box{ position: absolute; top: 0; width: 50%; height: 100%; display: flex; justify-content: center; flex-direction: column; padding: 0 40px; }
        .form-box.Login{ left: 0; }
        .form-box.Login .animation{ transform: translateX(0%); transition: .7s; opacity: 1; transition-delay: calc(.1s * var(--S)); }
        .container.active .form-box.Login .animation{ transform: translateX(-120%); opacity: 0; transition-delay: calc(.1s * var(--D)); }
        .form-box.Register{ right: 0; }
        .form-box.Register .animation{ transform: translateX(120%); transition: .7s ease; opacity: 0; filter: blur(10px); transition-delay: calc(.1s * var(--S)); }
        .container.active .form-box.Register .animation{ transform: translateX(0%); opacity: 1; filter: blur(0px); transition-delay: calc(.1s * var(--li)); }
        .form-box h2{ font-size: 32px; text-align: center; color: #fff; }
        .form-box .input-box{ position: relative; width: 100%; height: 50px; margin-top: 25px; }
        .input-box input{ width: 100%; height: 100%; background: transparent; border: none; outline: none; font-size: 16px; color: #fff; font-weight: 600; border-bottom: 2px solid #fff; padding-right: 23px; transition: .5s; }
        .input-box input:-webkit-autofill, .input-box input:-webkit-autofill:hover, .input-box input:-webkit-autofill:focus, .input-box input:-webkit-autofill:active { -webkit-box-shadow: 0 0 0 30px #2d2d39 inset !important; -webkit-text-fill-color: #fff !important; caret-color: #fff; }
        .input-box input:focus, .input-box input:valid{ border-bottom: 2px solid #e46033; }
        .input-box label{ position: absolute; top: 50%; left: 0; transform: translateY(-50%); font-size: 16px; color: #fff; transition: .5s; pointer-events: none; }
        .input-box input:focus ~ label, .input-box input:valid ~ label{ top: -5px; color: #e46033; }
        .input-box box-icon{ position: absolute; top: 50%; right: 0; font-size: 18px; transform: translateY(-50%); color: #fff; }
        .input-box input:focus ~ box-icon, .input-box input:valid ~ box-icon{ color: #e46033; }
        .btn{ position: relative; width: 100%; height: 45px; background: transparent; border-radius: 40px; cursor: pointer; font-size: 16px; font-weight: 600; border: 2px solid #e46033; overflow: hidden; z-index: 1; margin-top: 30px; color: #fff; }
        .btn::before{ content: ""; position: absolute; height: 300%; width: 100%; background: linear-gradient(#25252b, #e46033, #25252b, #e46033); top: -100%; left: 0; z-index: -1; transition: .5s; }
        .btn:hover:before{ top: 0; }
        .regi-link{ font-size: 14px; text-align: center; margin: 20px 0 10px; color: #fff; }
        .regi-link a{ text-decoration: none; color: #e46033; font-weight: 600; }
        .regi-link a:hover{ text-decoration: underline; }
        .info-content{ position: absolute; top: 0; height: 100%; width: 50%; display: flex; justify-content: center; flex-direction: column; }
        .info-content.Login{ right: 0; text-align: right; padding: 0 40px 60px 150px; }
        .info-content.Login .animation{ transform: translateX(0); transition: .7s ease; transition-delay: calc(.1s * var(--S)); opacity: 1; filter: blur(0px); }
        .container.active .info-content.Login .animation{ transform: translateX(120%); opacity: 0; filter: blur(10px); transition-delay: calc(.1s * var(--D)); }
        .info-content.Register{ left: 0; text-align: left; padding: 0 150px 60px 38px; pointer-events: none; }
        .info-content.Register .animation{ transform: translateX(-120%); transition: .7s ease; opacity: 0; filter: blur(10PX); transition-delay: calc(.1s * var(--S)); }
        .container.active .info-content.Register .animation{ transform: translateX(0%); opacity: 1; filter: blur(0); transition-delay: calc(.1s * var(--li)); }
        .info-content h2{ text-transform: uppercase; font-size: 32px; line-height: 1.3; color: #fff; }
        .info-content p{ font-size: 16px; color: #fff; }
        .container .curved-shape{ position: absolute; right: 0; top: -5px; height: 600px; width: 850px; background: linear-gradient(45deg, #25252b, #e46033); transform: rotate(10deg) skewY(40deg); transform-origin: bottom right; transition: 1.5s ease; transition-delay: 1.6s; }
        .container.active .curved-shape{ transform: rotate(0deg) skewY(0deg); transition-delay: .5s; }
        .container .curved-shape2{ position: absolute; left: 250px; top: 100%; height: 700px; width: 850px; background: #25252b; border-top: 3px solid #e46033; transform: rotate(0deg) skewY(0deg); transform-origin: bottom left; transition: 1.5s ease; transition-delay: .5s; }
        .container.active .curved-shape2{ transform: rotate(-11deg) skewY(-41deg); transition-delay: 1.2s; }
        .message-box { font-size: 14px; text-align: center; margin-top: 15px; padding: 10px; width: 100%; border-radius: 40px; font-weight: 500; }
        .error { color: #e46033; border: 2px solid #e46033; background: rgba(228, 96, 51, 0.1); }
        .success { color: #27ae60; border: 2px solid #27ae60; background: rgba(39, 174, 96, 0.1); }
    </style>
</head>
<body>
    <div class="container">
        <div class="curved-shape"></div>
        <div class="curved-shape2"></div>
        
        <div class="form-box Login">
            <h2 class="animation" style="--D:0; --S:21">Login Turista</h2>
            
            <?php if ($error_login): ?><div class="message-box error animation" style="--D:1; --S:22"><?= htmlspecialchars($error_login) ?></div><?php endif; ?>
            <?php if ($exito_registro): ?><div class="message-box success animation" style="--D:1; --S:22"><?= htmlspecialchars($exito_registro) ?></div><?php endif; ?>

            <form action="api/procesar_login_turista.php" method="POST">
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
                <div class="regi-link animation" style="--D:4; --S:25"><p style="color: #fff;">¿No tienes cuenta? <br> <a href="#" class="SignUpLink">Regístrate</a></p></div>
            </form>
        </div>

        <div class="info-content Login">
            <h2 class="animation" style="--D:0; --S:20">¡Bienvenido!</h2>
            <p class="animation" style="--D:1; --S:21">Inicia sesión para gestionar tus reservas y dejar reseñas.</p>
        </div>

        <div class="form-box Register">
            <h2 class="animation" style="--li:17; --S:0">Registro de Turista</h2>
            <?php if ($error_registro): ?><div class="message-box error animation" style="--li:18; --S:1"><?= htmlspecialchars($error_registro) ?></div><?php endif; ?>

            <form action="api/procesar_registro_turista.php" method="POST">
                <div class="input-box animation" style="--li:18; --S:1">
                    <input type="text" name="nombre_completo" required>
                    <label>Nombre Completo</label>
                    <box-icon type='solid' name='user' color="gray"></box-icon>
                </div>
                <div class="input-box animation" style="--li:19; --S:2">
                    <input type="email" name="email" required>
                    <label>Email</label>
                    <box-icon name='envelope' type='solid' color="gray"></box-icon>
                </div>
                <div class="input-box animation" style="--li:20; --S:3">
                    <input type="password" name="contrasena" required minlength="8">
                    <label>Contraseña (mín. 8 caracteres)</label>
                    <box-icon name='lock-alt' type='solid' color="gray"></box-icon>
                </div>
                <div class="animation" style="--li:21; --S:4"><button class="btn" type="submit">Registrarme</button></div>
                <div class="regi-link animation" style="--li:22; --S:5"><p style="color: #fff;">¿Ya tienes una cuenta? <br> <a href="#" class="SignInLink">Inicia Sesión</a></p></div>
            </form>
        </div>

        <div class="info-content Register">
            <h2 class="animation" style="--li:17; --S:0">¡Únete!</h2>
            <p class="animation" style="--li:18; --S:1">Regístrate para reservar tours y alojamientos únicos en el Chocó.</p>
        </div>
    </div>

    <script>
        const container = document.querySelector('.container');
        const LoginLink = document.querySelector('.SignInLink');
        const RegisterLink = document.querySelector('.SignUpLink');
        RegisterLink.addEventListener('click', (e) => { e.preventDefault(); container.classList.add('active'); });
        LoginLink.addEventListener('click', (e) => { e.preventDefault(); container.classList.remove('active'); });
        <?php if ($error_registro) { echo "container.classList.add('active');"; } ?>
    </script>
</body>
</html>