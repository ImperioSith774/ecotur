<?php 

require_once __DIR__ . '/../components/query.php';
session_start();
$sql = new Query();

require_once 'audit_helper.php';
$auditoria = new AuditoriaHelper();
$auditoria->clear_vars();
$auditoria->config_audit();

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $usuario = $sql->query("select * from usuarios where email = :i",[":i" => $_POST['email']])->fetch() ?? null;
    if($usuario){
        header("Location: ../auth_turista.php?registro=1");
    }
    $sql->query("insert into usuarios(nombre_completo, email, hash_password) values(:nm, :e, :hp)", [
        ":nm" => $_POST['nombre'],
        ":e" => $_POST['email'],
        ":hp" => password_hash($_POST['contrasena'], PASSWORD_BCRYPT)
    ]);

    $usuario = $sql->query("select * from usuarios where email = :i",[":i" => $_POST['email']])->fetch();

    session_regenerate_id(true);
    $_SESSION['id_usuario'] = $usuario['id_usuario'];
    $_SESSION['nombre_usuario'] = $usuario['nombre_completo'];
    $_SESSION['rol_usuario'] = $usuario['rol'];
    header("Location: ../index.php");
    exit;
}

header("Location: ../auth_turista.php?registro=1");