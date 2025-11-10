<?php
// 1. Activar todos los errores
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>Diagnóstico del Proyecto Chocó Ecotur</h1>";
echo "<p>Iniciando prueba...</p>";

$errores = 0;

// --- PRUEBA 1: EL ARCHIVO DE CONEXIÓN ---
$ruta_conexion = __DIR__ . DIRECTORY_SEPARATOR . 'conexion.php';
echo "<h2>Prueba 1: Archivo de Conexión</h2>";

if (file_exists($ruta_conexion)) {
    echo "<p style='color:green; font-weight:bold;'>[ÉXITO] El archivo 'conexion.php' existe en la raíz.</p>";
} else {
    echo "<p style='color:red; font-weight:bold;'>[FALLO] No se encuentra 'conexion.php' en la carpeta raíz (" . __DIR__ . ").</p>";
    $errores++;
    exit;
}

// --- PRUEBA 2: CONEXIÓN A BASE DE DATOS ---
echo "<h2>Prueba 2: Conexión a Base de Datos</h2>";
try {
    require_once $ruta_conexion;
    // La variable $dbname viene de 'conexion.php'
    echo "<p style='color:green; font-weight:bold;'>[ÉXITO] Conexión a la base de datos '{$dbname}' en '{$servername}' exitosa.</p>";
} catch (Throwable $e) {
    echo "<p style='color:red; font-weight:bold;'>[FALLO] No se pudo conectar a la BD.</p>";
    echo "<pre style='background:#fff0f0; border:1px solid red; padding:10px;'>Error: " . htmlspecialchars($e->getMessage()) . "</pre>";
    echo "<p><b>Solución:</b> Asegúrate de que XAMPP/MySQL esté corriendo y que la base de datos 'choco_ecotur' exista.</p>";
    $errores++;
    exit;
}

// --- PRUEBA 3: CARPETA API ---
$ruta_api = __DIR__ . DIRECTORY_SEPARATOR . 'api';
echo "<h2>Prueba 3: Carpeta 'api'</h2>";
if (is_dir($ruta_api)) {
    echo "<p style='color:green; font-weight:bold;'>[ÉXITO] La carpeta 'api' existe.</p>";
} else {
    echo "<p style='color:red; font-weight:bold;'>[FALLO] No se encuentra la carpeta 'api' en " . __DIR__ . ".</p>";
    echo "<p><b>Solución:</b> Crea la carpeta 'api' y mueve los archivos 'procesar_login...' y 'procesar_registro...' adentro.</p>";
    $errores++;
}

// --- PRUEBA 4: RUTA RELATIVA (El error más probable) ---
echo "<h2>Prueba 4: Ruta de Inclusión (../conexion.php)</h2>";
$ruta_api_backend = $ruta_api . DIRECTORY_SEPARATOR . 'procesar_login_operador.php';
$ruta_conexion_desde_api = $ruta_api . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'conexion.php';

if (file_exists($ruta_api_backend)) {
    echo "<p style='color:green;'>[OK] El archivo 'procesar_login_operador.php' existe.</p>";
    
    // realpath() resuelve las rutas (ej. 'api/../conexion.php' se convierte en 'conexion.php')
    if (realpath($ruta_conexion_desde_api) == realpath($ruta_conexion)) {
        echo "<p style='color:green; font-weight:bold;'>[ÉXITO] La ruta '../conexion.php' desde la carpeta 'api' es correcta.</p>";
    } else {
        echo "<p style='color:red; font-weight:bold;'>[FALLO] La ruta '../conexion.php' desde la carpeta 'api' NO lleva al archivo 'conexion.php' principal.</p>";
        echo "<p><b>Solución:</b> Revisa tu estructura. La carpeta 'api' debe estar DENTRO de la carpeta raíz, no al mismo nivel.</p>";
        $errores++;
    }
} else {
    echo "<p style='color:red; font-weight:bold;'>[FALLO] No se encuentra 'procesar_login_operador.php' dentro de la carpeta 'api'.</p>";
    $errores++;
}

// --- PRUEBA 5: TABLA USUARIOS ---
echo "<h2>Prueba 5: Tabla 'Usuarios'</h2>";
try {
    // Usamos las columnas que definimos para el bloqueo
    $resultado = $conn->query("SELECT id_usuario, email, rol, intentos_fallidos, cuenta_bloqueada_hasta FROM Usuarios LIMIT 1");
    echo "<p style='color:green; font-weight:bold;'>[ÉXITO] Se pudo consultar la tabla 'Usuarios'.</p>";
} catch (mysqli_sql_exception $e) {
    echo "<p style='color:red; font-weight:bold;'>[FALLO] No se pudo consultar la tabla 'Usuarios'.</p>";
    echo "<pre style='background:#fff0f0; border:1px solid red; padding:10px;'>Error: " . htmlspecialchars($e->getMessage()) . "</pre>";
    echo "<p><b>Solución:</b> Asegúrate de haber ejecutado el script SQL (el de MySQL/MariaDB) en tu base de datos 'choco_ecotur'.</g>";
    $errores++;
}

echo "<hr><h3>Diagnóstico finalizado.</h3>";
if ($errores == 0) {
    echo "<h2 style='color:green;'>¡TODO PARECE CORRECTO!</h2>";
    echo "<p>Si aún falla, el problema puede ser el caché del navegador o un error en la lógica de 'procesar_login_operador.php' (revisa la lógica de password_verify).</p>";
} else {
    echo "<h2 style='color:red;'>Se encontraron {$errores} errores. Por favor, revisa los mensajes [FALLO] de arriba.</h2>";
}

$conn->close();
?>