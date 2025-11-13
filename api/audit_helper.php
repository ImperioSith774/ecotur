<?php

require_once __DIR__ . '/../components/query.php';

class AuditoriaHelper {
    private $pdo;
    public function __construct(){
        $this->pdo = new Query();
    }
    public function getClientIp() {
        $ip_keys = [
            'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP',
            'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED', 'REMOTE_ADDR'
        ];
        
        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }
    
    public function getUserAgent() {
        return $_SERVER['HTTP_USER_AGENT'] ?? 'Desconocido';
    }
    
    public function clear_vars(){
        $this->pdo->query("call sp_LimpiarContextoAuditoria");
    }

    public function config_audit($id_usuario = null, $usuario = null, $tipo_usuario = null) {
        try {
            if(session_status() == PHP_SESSION_NONE){
                session_start();
            }
            $ip = self::getClientIp();
            $user_agent = self::getUserAgent();
            $nombre_admin = null;
            $rol_admin = null;
            if(isset($_SESSION['nombre_admin'])){
                $nombre_admin = $_SESSION['nombre_admin'];
            }
            if(isset($_SESSION['rol_admin'])){
                $nombre_admin = $_SESSION['rol_admin'];
            }
            $id_usuario = $id_usuario ?? ($_SESSION['id_usuario'] ?? null);
            $usuario = (($usuario ?? $nombre_admin) ?? $_SESSION['nombre_usuario']) ?? 'Sistema';
            $tipo_usuario = (($tipo_usuario ?? $_SESSION['rol_usuario']) ?? $rol_admin) ?? 'Sistema';
            
            $this->pdo->query("SET 
                @auditoria_id_usuario = :id_usuario,
                @auditoria_usuario = :usuario,
                @auditoria_tipo_usuario = :tipo_usuario,
                @auditoria_ip_address = :ip_address,
                @auditoria_user_agent = :user_agent", [
                ':id_usuario' => $id_usuario,
                ':usuario' => $usuario,
                ':tipo_usuario' => $tipo_usuario,
                ':ip_address' => $ip,
                ':user_agent' => $user_agent
            ]);
            return true;
        } catch (Exception $e) {
            error_log("Error configurando auditoría: " . $e->getMessage());
            return false;
        }
    }
    public function register($accion, $tabla_afectada, $id_registro = null, $descripcion = '', $valores_anteriores = null, $valores_nuevos = null, $estado = 'EXITOSO', $detalles_error = null) {
        try {
            
            
            $valores_anteriores_json = $valores_anteriores ? json_encode($valores_anteriores) : null;
            $valores_nuevos_json = $valores_nuevos ? json_encode($valores_nuevos) : null;

            $this->pdo->query("CALL sp_RegistrarAuditoria(:a, :b, :c, :d, :f, :g, :h, :i)", [
                ":a" => $accion, 
                ":b" => $tabla_afectada, 
                ":c" => $id_registro,
                ":d" => $valores_anteriores_json, 
                ":f" => $valores_nuevos_json,
                ":g" => $descripcion, 
                ":h" => $estado, 
                ":i" => $detalles_error
            ]);
            
            return true;
        } catch (Exception $e) {
            error_log("Error en auditoría manual: " . $e->getMessage());
            return false;
        }
    }
}

?>