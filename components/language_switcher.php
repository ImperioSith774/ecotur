<?php
require_once __DIR__ . '/../languages/LanguageManager.php';

$langManager = LanguageManager::getInstance();
if (isset($_POST['lang'])) {
    $newLang = $_POST['lang'];
    $langManager->setLanguage($newLang);
}

$currentLang = $langManager->getCurrentLanguage();

?>

<form id="lang-selector-form">
    <select name="lang" onchange="switch_lang()" class="lang-select" id="lang-selector">
        <option value="es" <?= $currentLang === 'es' ? 'selected' : '' ?>>Es</option>
        <option value="en" <?= $currentLang === 'en' ? 'selected' : '' ?>>En</option>
    </select>
</form>
<script>
    const switch_lang = async () => {
        const f = document.getElementById('lang-selector-form');
        await fetch(window.location.href, { method: 'POST', body: new FormData(f) });
        window.location.replace(window.location.href);
    }
</script>
