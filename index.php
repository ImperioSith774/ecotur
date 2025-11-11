<?php
session_start();
require_once 'conexion.php';
require_once 'languages/LanguageManager.php';

$langManager = LanguageManager::getInstance();
$currentLang = $langManager->getCurrentLanguage();

$servicios_publicos = [];
try {
    $sql = "SELECT 
                id_servicio, 
                titulo_servicio, 
                municipio, 
                nombre_operador, 
                foto_portada_url,
                tipo_actividad,
                precio_estimado,
                (SELECT AVG(calificacion) FROM Resenas r JOIN Reservas res ON r.id_reserva = res.id_reserva WHERE res.id_servicio = V_Servicios_Publicos.id_servicio) AS calificacion_promedio
            FROM V_Servicios_Publicos
            ORDER BY calificacion_promedio DESC, created_at DESC
            LIMIT 5";
            
    $resultado = $conn->query($sql);
    while ($fila = $resultado->fetch_assoc()) {
        $servicios_publicos[] = $fila;
    }
} catch (mysqli_sql_exception $e) {
    $error_carga = "Error al cargar los servicios: " . $e->getMessage();
}
    


$conn->close();
?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chocó Ecotur - Inspírate y Viaja</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href='public/css/index.css' rel='stylesheet'>
</head>
<body>
    <div class="top-bar">
        <div class="container">
            <div class="top-bar-left">
                <a href="#"><i class='bx bxs-phone'></i> (+57) 300 123 4567</a>
                <a href="#"><i class='bx bxs-envelope'></i> info@chocoecotur.com</a>
            </div>
            <div class="top-bar-right">
                <a href="#"><i class='bx bxl-facebook'></i></a>
                <a href="#"><i class='bx bxl-instagram'></i></a>
                <a href="#"><i class='bx bxl-whatsapp'></i></a>
            </div>
        </div>
    </div>

    <header class="header">
        <div class="container">
            <div class="App-title">
                <a href="index.php" class="logo">Chocó Ecotur</a>
                <?php include 'components/language_switcher.php'; ?>
            </div>
            <nav class="nav-links">
                <a href="index.php"><?= __('nav_home') ?></a>
                <a href="#"><?= __('nav_about') ?></a>
                <a href="#"><?= __('nav_tours') ?></a>
                <a href="#"><?= __('nav_lodging') ?></a>
                <a href="#"><?= __('nav_contact') ?></a>
            </nav>
            <div class="header-actions">
                <?php if (isset($_SESSION['id_usuario']) && $_SESSION['rol_usuario'] === 'Turista'): ?>
                    <div class="user-menu">
                        <div class="user-info">
                            <i class='bx bxs-user-circle'></i>
                            <span class="user-name"><?= htmlspecialchars($_SESSION['nombre_usuario']) ?></span>
                        </div>
                        <a href="reserva.php" class="btn-secondary">
                            <i class='bx bx-calendar-check'></i> <?=__('nav_my_reservations')?>
                        </a>
                        <a href="logout.php" class="btn-secondary">
                            <i class='bx bx-log-out'></i> <?=__('nav_out')?>
                        </a>
                    </div>
                <?php else: ?>
                    <a href="auth_turista.php" class="btn-secondary">
                        <i class='bx bx-log-in'></i> <?= __('nav_login') ?>
                    </a>
                    <a href="auth_operador.php" class="btn-primary"><?= __('nav_register_service') ?></a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main>
        <?php if (isset($_SESSION['mensaje_exito'])): ?>
            <div style="background: #d4edda; color: #155724; padding: 15px; text-align: center; border: 1px solid #c3e6cb;">
                <?= htmlspecialchars($_SESSION['mensaje_exito']) ?>
            </div>
            <?php unset($_SESSION['mensaje_exito']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['mensaje_error'])): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 15px; text-align: center; border: 1px solid #f5c6cb;">
                <?= htmlspecialchars($_SESSION['mensaje_error']) ?>
            </div>
            <?php unset($_SESSION['mensaje_error']); ?>
        <?php endif; ?>

        <div class="hero-search-wrapper">
            <div class="container">
                <div class="search-container">
                    <p class="sub-title"><?= __('search_our_packages') ?></p>
                    <h1><?= __('search_find_adventure') ?></h1>
                    
                    <form action="#" class="search-form">
                        <div class="input-group">
                            <label><?= __('search_select_destination') ?></label>
                            <input type="text" placeholder="<?= __('search_destination_placeholder') ?>" id="search-select-destination">
                        </div>
                        <div class="input-group">
                            <label><?= __('search_select_operator') ?></label>
                            <input type="text" id="search-select-operator">
                        </div>
                        <div class="input-group">
                            <label><?= __('search_max_price') ?> (COP)</label>
                            <input type="text" placeholder="<?= __('search_price_placeholder') ?>" id="search-select-price-destination">
                        </div>
                        <div class="search-filters">
                            <div class="filters-left">
                                <a href="#">+ MÁS FILTROS</a>
                            </div>
                            <div class="filters-right">
                                <span><input type="checkbox"> Solo promociones</span>
                                <div class="view-toggle">
                                    <button type="button"><i class='bx bx-grid-alt'></i></button>
                                    <button type="button"><i class='bx bx-list-ul'></i></button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <section class="services-section">
            <div class="container">
            <div class="services-grid" id="servicesGrid"></div>
        </div>
        
        <section class="footer-newsletter">
            <div class="container">
                <p><?= __('newsletter_stay_in_touch') ?></p>
                <h2><?= __('newsletter_travel_with_us') ?></h2>
                <form class="newsletter-form">
                    <input type="email" placeholder="<?= __('newsletter_email_placeholder') ?>">
                    <button type="submit"><?= __('newsletter_submit') ?></button>
                </form>
            </div>
        </section>
    </main>
    
    <footer class="footer-main">
        <div class="container">
            <div class="footer-col">
                <h4 class="logo">Chocó Ecotur</h4>
                <p><?= __('footer_description') ?></p>
            </div>
            <div class="footer-col">
                <h4><?= __('footer_our_agency') ?></h4>
                <ul>
                    <li><a href="#"><?= __('footer_services') ?></a></li>
                    <li><a href="#"><?= __('footer_insurance') ?></a></li>
                    <li><a href="#"><?= __('footer_about') ?></a></li>
                    <li><a href="#"><?= __('footer_tourism') ?></a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4><?= __('footer_partners') ?></h4>
                <ul>
                    <li><a href="#">Booking</a></li>
                    <li><a href="#">Trivago</a></li>
                    <li><a href="#">TripAdvisor</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4><?= __('footer_destinations') ?></h4>
                <ul>
                    <li><a href="#">Nuquí</a></li>
                    <li><a href="#">Bahía Solano</a></li>
                    <li><a href="#">Quibdó</a></li>
                    <li><a href="#">Río Atrato</a></li>
                </ul>
            </div>
        </div>
    </footer>
    
    <div class="copyright-bar">
        <p>PROYECTO FINAL INGENIERÍA DE SOFTWARE - 2025</p>
    </div>

    
</section>

    <script>
        const error_carga = null;
        let view_services = <?= json_encode($servicios_publicos) ?>;;
        let servicios_publicos = view_services;
        const grid = document.getElementById("servicesGrid");
        document.addEventListener("DOMContentLoaded", function() {
            load_services();
        });
        function load_services(){
            if (error_carga) {
                grid.innerHTML = `
                    <p style="color: red; grid-column: 1 / -1; text-align: center;">
                        ${error_carga}
                    </p>
                `;
            } else if (!servicios_publicos || servicios_publicos.length === 0) {
                grid.innerHTML = `
                    <p style="color: var(--color-texto-secundario); grid-column: 1 / -1; text-align: center;">
                        ${"<?= __('services_no_availables')?>"}
                    </p>
                `;
            } else {
                grid.innerHTML = servicios_publicos.map(servicio => {
                    const hasimg = servicio.foto_portada_url;
                    const img = `<img src="${servicio.foto_portada_url}" 
                                alt="${servicio.titulo_servicio}"
                                onerror="this.style.objectFit='cover';">
                                >`;
                    const bk = "background: linear-gradient(135deg, var(--color-primario) 0%, var(--color-secundario) 100%)"
                    return`
                    <div class="service-card">
                        <div class="img-wrapper" style="${hasimg? "" : bk}">
                            ${hasimg? img : ""}
                        </div>
                        <div class="service-card-content">
                            <div class="card-top-row">
                                <span class="tipo-actividad">${servicio.tipo_actividad.toUpperCase()}</span>
                                <span class="precio">${servicio.precio_estimado}</span>
                            </div>
                            <h3>${servicio.titulo_servicio}</h3>
                            <p>operado por: ${servicio.nombre_operador}<p>
                            <div class="location">
                                <i class='bx bx-map'></i>
                                ${servicio.municipio}
                            </div>
                            <a href="servicio_detalle.php?id=${servicio.id_servicio}" class="btn-details">DETALLES</a>
                        </div>
                    </div>
                `}).join('');
            }
        }
        document.getElementById("search-select-destination").addEventListener("input", (e) => {
            const find = e.target.value.toLowerCase();
            select_destination_by_name(find);
        });
        document.getElementById("search-select-price-destination").addEventListener("input", (e) => {
            const find = e.target.value.toLowerCase();
            select_destination_by_price(find);
        });
        document.getElementById("search-select-operator").addEventListener("input", (e) => {
            const find = e.target.value.toLowerCase();
            find_operators(find);
        });

        function select_destination_by_name(find){
            if(find === ''){
                servicios_publicos = view_services;
                load_services();
            }
            else{
                filtrarServicios(find, 0, "");
            }
        }
        
        function select_destination_by_price(find){
            if(find === ""){
                servicios_publicos = view_services;
                load_services();
            }
            else{
                filtrarServicios("", find, "");
            }
        }

        function find_operators(find){
            if(find === ""){
                servicios_publicos = view_services;
                load_services();
            }
            else{
                filtrarServicios("", "", find);
            }
        }

        

        function filtrarServicios(input, price, operator) {
            const texto = input.trim().toLowerCase();

            const filtrados = view_services.filter(s => {
            const coincideTexto = s.titulo_servicio.toLowerCase().includes(texto) ||
                                    s.municipio.toLowerCase().includes(texto);
            const coincideTipo = price === 0 || s.precio_estimado.toLowerCase().includes(price);
            const conincide_operador = operator === "" || s.nombre_operador.toLowerCase().includes(operator);
            return coincideTexto && coincideTipo && conincide_operador;
            });
            servicios_publicos = filtrados;
            load_services();
        }

    </script>
</body>
</html>