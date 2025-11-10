<?php
require_once __DIR__ . '/../languages/LanguageManager.php';

$langManager = LanguageManager::getInstance();

if (isset($_POST['lang'])) {
    $newLang = $_POST['lang'];
    $langManager->setLanguage($newLang);
}
$currentLang = $langManager->getCurrentLanguage();
?>

<style>
    select { 
        background: linear-gradient(135deg, var(--color-primario) 0%, var(--color-secundario) 100%);
        color: var(--color-texto-blanco); 
        padding: 5px 10px; 
        border-radius: 50px;
        font-weight: 500;
        margin: 15%;
    }

    select option{
        color: var(--color-texto-principal);
    }
</style>

<form id="lang-selector-form">
    <select name="lang" onchange="switch_lang()" class="lang-select" id="lang-selector">
        <option value="es" <?= $currentLang === 'es' ? 'selected' : '' ?>>Español</option>
        <option value="en" <?= $currentLang === 'en' ? 'selected' : '' ?>>English</option>
    </select>
</form>
<script>
    const switch_lang = async () => {
        const f = document.getElementById('lang-selector-form');
        await fetch(window.location.href, { method: 'POST', body: new FormData(f) });
        window.location.replace(window.location.href);
    }
</script>
