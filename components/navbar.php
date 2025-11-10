<?php
require_once __DIR__ . '/../languages/LanguageManager.php';

class Navbar {
    public function render($activePage, $pages = [], $class, $id = '') {
        echo '<nav class="navbar-'.$class.'" id="'.$id.'">';
        echo '<div class="nav-content">';
        echo '<ul>';
        foreach ($pages as $page => $title) {
            $activeClass = ($activePage === $page) ? 'active' : '';
            // Usar la función de traducción
            $translatedTitle = __($title);
            echo "<li class='$activeClass'><a href='/$page.php'>$translatedTitle</a></li>";
        }
        echo '</ul>';
        echo '<div class="nav-right">';
        include __DIR__ . '/language_switcher.php';
        echo '</div>';
        echo '</div>';
        echo '</nav>';
    }
}

// Agregar estilos para el nuevo layout
echo '<style>
.nav-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    width: 100%;
    padding: 0 20px;
}
.nav-right {
    display: flex;
    align-items: center;
}
</style>';
