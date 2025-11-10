<?php
class LanguageManager {
    private static $instance = null;
    private $currentLang = 'es';
    private $translations = [];
    private $supportedLangs = ['es', 'en'];

    private function __construct() {
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->loadLanguagePreference();
        
        $this->loadTranslations();
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function loadLanguagePreference() {
        if (isset($_SESSION['user_lang'])) {
            $this->currentLang = $_SESSION['user_lang'];
        } elseif (isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
            $browserLang = substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2);
            if (in_array($browserLang, $this->supportedLangs)) {
                $this->currentLang = $browserLang;
            }
        }
    }

    private function loadTranslations() {
        $langFile = __DIR__ . "/{$this->currentLang}.php";
        if (file_exists($langFile)) {
            require $langFile;
            if (isset($lang)) {
                $this->translations = $lang;
            }
        }
    }

    public function setLanguage($lang) {
        if (in_array($lang, $this->supportedLangs)) {
            $this->currentLang = $lang;
            $_SESSION['user_lang'] = $lang;
            $this->loadTranslations();
            return true;
        }
        return false;
    }

    public function getCurrentLanguage() {
        return $this->currentLang;
    }

    public function translate($key) {
        return $this->translations[$key] ?? $key;
    }

    public function getSupportedLanguages() {
        return $this->supportedLangs;
    }
}

// Función helper global para facilitar las traducciones
function __($key) {
    return LanguageManager::getInstance()->translate($key);
}
?>