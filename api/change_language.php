<?php
require_once __DIR__ . '/../languages/LanguageManager.php';

// Calcular la ruta base del proyecto (ruta del primer segmento si el proyecto está en una subcarpeta)
$segments = explode('/', trim($_SERVER['SCRIPT_NAME'], '/'));
if (count($segments) > 1) {
    $basePath = '/' . $segments[0];
} else {
    $basePath = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lang'])) {
    $langManager = LanguageManager::getInstance();
    $newLang = $_POST['lang'];
    
    if ($langManager->setLanguage($newLang)) {
        // Obtener la URL del referer
        $referer = $_SERVER['HTTP_REFERER'] ?? '';

        if (!empty($referer)) {
            $refererHost = parse_url($referer, PHP_URL_HOST);
            $parsedReferer = parse_url($referer, PHP_URL_PATH);

            // Verificar que el referer sea de este host y pertenezca al proyecto
            if ($refererHost === ($_SERVER['HTTP_HOST'] ?? '') && !empty($parsedReferer) && strpos($parsedReferer, $basePath) === 0) {
                header("Location: $referer");
                exit;
            }
        }
        
        // Redirigir al index del proyecto
        header("Location: {$basePath}/index.php");
        exit;
    }
}

// Si algo falla o no hay referer válido, redirigir al index del proyecto
header("Location: {$basePath}/index.php");
exit;
?>