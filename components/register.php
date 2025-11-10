require_once __DIR__ . '/../models/db.php';
require_once __DIR__ . '/../components/query.php';

class Register {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function registerUser($email, $password) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 4];
        }

        if (strlen($password) < 8) {
            return ['success' => false, 'message' => 5];
        }

        $sql = new Query();
        $result = $sql->query("SELECT * FROM usuarios WHERE correo = :e", [':e' => $email]);

        if ($result->rows() > 0) {
            return ['success' => false, 'message' => 1];
        }

        $sql->query("INSERT INTO usuarios (correo, contraseña) VALUES (:e, :p)", [':e' => $email, ':p' => password_hash($password, PASSWORD_BCRYPT)]);

        return ['success' => true];
    }
}