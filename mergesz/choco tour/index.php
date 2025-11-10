<?php
// 1. Incluir la conexión a la base de datos
require_once 'conexion.php';

// 2. Lógica de Base de Datos: Obtener los servicios validados
// Usamos la VISTA 'V_Servicios_Publicos' que creamos en la Fase 2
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
            LIMIT 6"; // Mostrar los 6 mejores
            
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
    
    <style>
        :root {
            --color-primario: #007bff; 
            --color-secundario: #00c6d9; 
            --color-texto-principal: #333;
            --color-texto-secundario: #6c757d;
            --color-texto-blanco: #ffffff;
            --color-fondo: #ffffff;
            --color-fondo-claro: #f8f9fa;
            --color-fondo-oscuro: #25252b;
            --color-borde: #eee;
            --radio-bordes: 8px;
            --sombra-suave: 0 5px 20px rgba(0, 0, 0, 0.07);
        }
        body { margin: 0; font-family: 'Poppins', sans-serif; color: var(--color-texto-principal); background-color: var(--color-fondo-claro); }
        .container { width: 90%; max-width: 1200px; margin: 0 auto; }
        a { text-decoration: none; color: var(--color-primario); transition: all 0.3s ease; }
        a:hover { color: var(--color-secundario); }
        
        /* --- 1. Top Bar (Negra) --- */
        .top-bar { background-color: #333; color: var(--color-texto-secundario); padding: 8px 0; font-size: 0.8rem; }
        .top-bar .container { display: flex; justify-content: space-between; align-items: center; }
        .top-bar-left a, .top-bar-right a { color: var(--color-texto-secundario); margin-left: 15px; }
        .top-bar-left i, .top-bar-right i { margin-right: 5px; }

        /* --- 2. Header (Navegación Principal) --- */
        .header { background-color: var(--color-fondo); padding: 20px 0; box-shadow: var(--sombra-suave); position: sticky; top: 0; z-index: 1000; }
        .header .container { display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 1.8rem; font-weight: 700; color: var(--color-primario); text-decoration: none; }
        .nav-links a { margin-left: 20px; text-decoration: none; color: var(--color-texto-principal); font-weight: 500; }
        .btn-primary { background-image: linear-gradient(90deg, var(--color-secundario), var(--color-primario)); color: var(--color-texto-blanco); padding: 10px 20px; border-radius: 50px; font-weight: 500; }

        /* --- 3. Hero + Search (Contenedor Azul) --- */
        .hero-search-wrapper { background-image: linear-gradient(rgba(0,0,0,0.1), rgba(0,0,0,0.1)), url('https://i.imgur.com/g8VbO5g.jpeg'); background-size: cover; background-position: center; padding-top: 40px; }
        .search-container { background-image: linear-gradient(90deg, var(--color-secundario), var(--color-primario)); color: var(--color-texto-blanco); padding: 40px; border-radius: var(--radio-bordes); }
        .search-container .sub-title { font-size: 0.9rem; font-weight: 500; letter-spacing: 1px; }
        .search-container h1 { font-size: 2.5rem; margin: 5px 0 20px 0; }
        .search-form { background-color: var(--color-fondo); border-radius: var(--radio-bordes); padding: 20px; display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1); }
        .input-group { position: relative; }
        .input-group label { font-size: 0.8rem; color: var(--color-texto-secundario); font-weight: 500; }
        .input-group input { width: 100%; border: none; border-bottom: 2px solid var(--color-borde); padding: 8px 0; font-size: 1rem; font-weight: 500; outline: none; color: var(--color-texto-principal); }
        .search-filters { grid-column: 1 / -1; display: flex; justify-content: space-between; align-items: center; margin-top: 10px; }
        .filters-left a { color: var(--color-primario); font-weight: 600; }
        .filters-right { display: flex; align-items: center; gap: 15px; }
        .view-toggle button { background: none; border: 1px solid var(--color-borde); padding: 8px 10px; border-radius: 5px; cursor: pointer; }

        /* --- 4. Sección de Servicios (Tarjetas) --- */
        .services-section { padding: 60px 0; background-color: var(--color-fondo-claro); }
        .services-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 30px; }
        .service-card { background-color: var(--color-fondo); border-radius: var(--radio-bordes); box-shadow: var(--sombra-suave); overflow: hidden; transition: all 0.3s ease; }
        .service-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1); }
        .img-wrapper { position: relative; width: 100%; height: 220px; overflow: hidden; }
        .img-wrapper img { width: 100%; height: 100%; object-fit: cover; }
        .sale-badge { position: absolute; top: 20px; right: 20px; background-color: var(--color-primario); color: var(--color-texto-blanco); padding: 5px 10px; border-radius: 5px; font-size: 0.8rem; font-weight: 600; }
        .service-card-content { padding: 25px; }
        .card-top-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
        .card-top-row .tipo-actividad { font-size: 0.8rem; font-weight: 600; color: var(--color-texto-secundario); letter-spacing: 0.5px; }
        .card-top-row .precio { font-size: 1.3rem; font-weight: 700; color: var(--color-primario); }
        .service-card h3 { font-size: 1.3rem; font-weight: 600; margin: 0 0 10px 0; color: var(--color-texto-principal); }
        .service-card .descripcion { font-size: 0.9rem; color: var(--color-texto-secundario); line-height: 1.6; margin-bottom: 20px; }
        .btn-details { background-color: var(--color-fondo); border: 2px solid var(--color-borde); color: var(--color-texto-principal); padding: 8px 18px; border-radius: 50px; text-decoration: none; font-weight: 500; transition: all 0.3s ease; }
        .btn-details:hover { background-color: var(--color-primario); border-color: var(--color-primario); color: #fff; }
        .service-card .location { color: var(--color-texto-secundario); font-weight: 500; margin-bottom: 20px; display: flex; align-items: center; }
        .service-card .location box-icon { fill: var(--color-texto-secundario); margin-right: 5px; }

        /* --- 5. Footer (Newsletter) --- */
        .footer-newsletter { padding: 60px 0; background-image: url('https://i.imgur.com/g8VbO5g.jpeg'); background-size: cover; background-position: center; text-align: center; color: var(--color-texto-blanco); }
        .footer-newsletter p { font-size: 0.9rem; letter-spacing: 1px; font-weight: 500; }
        .footer-newsletter h2 { font-size: 2rem; margin: 10px 0 20px 0; }
        .newsletter-form { display: flex; justify-content: center; max-width: 500px; margin: 0 auto; }
        .newsletter-form input { flex-grow: 1; padding: 15px; border: none; border-radius: 50px 0 0 50px; outline: none; }
        .newsletter-form button { padding: 15px 30px; border: none; border-radius: 0 50px 50px 0; background-color: var(--color-primario); color: var(--color-texto-blanco); font-weight: 600; cursor: pointer; }
        
        /* --- 6. Footer (Principal) --- */
        .footer-main { background-color: var(--color-fondo-oscuro); color: var(--color-texto-secundario); padding: 60px 0; }
        .footer-main .container { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 30px; }
        .footer-col h4 { color: var(--color-texto-blanco); font-size: 1.1rem; margin-bottom: 20px; }
        .footer-col p { line-height: 1.7; font-size: 0.9rem; }
        .footer-col ul { list-style: none; }
        .footer-col ul li { margin-bottom: 10px; }
        .footer-col ul a { color: var(--color-texto-secundario); }
        
        /* --- 7. Copyright Bar --- */
        .copyright-bar { background-color: #000; color: var(--color-texto-secundario); padding: 15px 0; text-align: center; font-size: 0.8rem; }
    </style>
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
            <a href="index.php" class="logo">Chocó Ecotur</a>
            <nav class="nav-links">
                <a href="#">Inicio</a>
                <a href="#">Sobre Nosotros</a>
                <a href="#">Tours</a>
                <a href="#">Alojamiento</a>
                <a href="#">Contacto</a>
                <a href="auth_operador.php" class="btn-primary">Registra tu Servicio</a>
            </nav>
        </div>
    </header>

    <main>
        <div class="hero-search-wrapper">
            <div class="container">
                <div class="search-container">
                    <p class="sub-title">NUESTROS PAQUETES</p>
                    <h1>Busca tu Aventura</h1>
                    
                    <form action="#" class="search-form">
                        <div class="input-group">
                            <label>Selecciona tu Destino</label>
                            <input type="text" placeholder="Ej: Nuquí, Bahía Solano...">
                        </div>
                        <div class="input-group">
                            <label>Selecciona tu Fecha</label>
                            <input type="date">
                        </div>
                        <div class="input-group">
                            <label>Precio Máximo (COP)</label>
                            <input type="text" placeholder="Ej: 500000">
                        </div>
                        <div class="search-filters">
                            <div class="filters-left">
                                <a href="#">+ MÁS FILTROS</a>
                            </div>
                            <div class="filters-right">
                                <span><input type="checkbox"> Solo promociones</span>
                                <div class="view-toggle">
                                    <button><i class='bx bx-grid-alt'></i></button>
                                    <button><i class='bx bx-list-ul'></i></button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <section class="services-section">
            <div class="container">
                <div class="services-grid">
                    
                    <?php if (isset($error_carga)): ?>
                        <p style="color: red; grid-column: 1 / -1; text-align: center;"><?= htmlspecialchars($error_carga) ?></p>
                    
                    <?php elseif (empty($servicios_publicos)): ?>
                        <p style="color: var(--color-texto-secundario); grid-column: 1 / -1; text-align: center;">Aún no hay servicios validados disponibles. ¡Vuelve pronto!</p>
                        
                    <?php else: ?>
                        <?php foreach ($servicios_publicos as $servicio): ?>
                            <div class="service-card">
                                <div class="img-wrapper">
                                    <img src="<?= htmlspecialchars($servicio['foto_portada_url'] ?? 'https://i.imgur.com/g8VbO5g.jpeg') ?>" alt="<?= htmlspecialchars($servicio['titulo_servicio']) ?>">
                                </div>
                                <div class="service-card-content">
                                    <div class="card-top-row">
                                        <span class="tipo-actividad"><?= htmlspecialchars(strtoupper($servicio['tipo_actividad'])) ?></span>
                                        <span class="precio"><?= htmlspecialchars($servicio['precio_estimado'] ?? 'Consultar') ?></span>
                                    </div>
                                    <h3><?= htmlspecialchars($servicio['titulo_servicio']) ?></h3>
                                    <div class="location">
                                        <box-icon name='map' size='xs'></box-icon>
                                        <?= htmlspecialchars($servicio['municipio']) ?>
                                    </div>
                                    <a href="servicio_detalle.php?id=<?= $servicio['id_servicio'] ?>" class="btn-details">DETALLES</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    
                </div>
            </div>
        </section>
        
        <section class="footer-newsletter">
            <div class="container">
                <p>MANTENTE EN CONTACTO</p>
                <h2>Viaja con Nosotros</h2>
                <form class="newsletter-form">
                    <input type="email" placeholder="Tu dirección de e-mail">
                    <button type="submit">ENVIAR</button>
                </form>
            </div>
        </section>
    </main>
    
    <footer class="footer-main">
        <div class="container">
            <div class="footer-col">
                <h4 class="logo">Chocó Ecotur</h4>
                <p>Descubre la biodiversidad y cultura del Chocó. Conectamos a viajeros con operadores locales validados para un turismo sostenible.</p>
            </div>
            <div class="footer-col">
                <h4>NUESTRA AGENCIA</h4>
                <ul>
                    <li><a href="#">Servicios</a></li>
                    <li><a href="#">Seguros</a></li>
                    <li><a href="#">Sobre Nosotros</a></li>
                    <li><a href="#">Turismo</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>ALIADOS</h4>
                <ul>
                    <li><a href="#">Booking</a></li>
                    <li><a href="#">Trivago</a></li>
                    <li><a href="#">TripAdvisor</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>DESTINOS</h4>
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

</body>
</html>