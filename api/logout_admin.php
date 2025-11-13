<?php
session_start();

// Destruir solo las variables de sesión del admin
unset($_SESSION['id_admin']);
unset($_SESSION['nombre_admin']);
unset($_SESSION['rol_admin']);
unset($_SESSION['email']);
// Opcional: destruir todo si admin y usuario no comparten sesión
// session_destroy();

// Redirigir al login del admin
header("Location: ../admin/auth_admin.php");
exit;
?>