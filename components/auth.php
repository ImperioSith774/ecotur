<?php
require_once __DIR__ . 'db.php';
require_once __DIR__ . 'query.php';
class Auth {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function is_plaintext_password($pass){
        if((strpos($pass, "$2y$") === 0 || strpos($pass, "$2a$") === 0 || strpos($pass, "$2b$") === 0) && strlen($pass) === 60) {
            return false;
        }
        return true;
    }

    public function hash_password($password) {
        if ($this->is_plaintext_password($password)) {
            return password_hash($password, PASSWORD_BCRYPT);
        }
        return $password;
    }

    public function authenticate($email, $password) {

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 3];
        }

        $sql = new Query();
        $result = $sql->query("SELECT * FROM usuarios WHERE email = :e", [':e' => $email]);

        if ($result->rows === 0) {
            redirect_with_error();
        }

        function redirect_with_error($mensaje) {
            $_SESSION['error_login'] = $mensaje;
            header("Location: ../auth_operador.php");
            exit;
        }
        $user = $result->fetch();
        
        if($this->is_plaintext_password($user['hash_password'])) {
            $hashed_password = password_hash($user['hash_password'], PASSWORD_BCRYPT);
            $sql->query("UPDATE usuarios SET hash_password = :new_pass WHERE id = :id", [
                ':new_pass' => $hashed_password,
                ':id' => $user['id_usuario']
            ]);
            
            if($password === $user['contraseña']) {
                return ['success' => true, 'user_id' => $user['id'], 'name' => $user['nombre'], 'role' => $user['rol'], 'email' => $user['correo']];
            }
        }
        
        if(password_verify($password, $user['contraseña'])) {
            return ['success' => true, 'user_id' => $user['id'], 'name' => $user['nombre'], 'role' => $user['rol'], 'email' => $user['correo']];
        } else {
            return ['success' => false, 'message' => 1];
        }
    }
}
?>