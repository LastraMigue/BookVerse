<?php
// Sesión y conexión (la cabecera necesita saber si hay alguien dentro)
require_once __DIR__ . '/../includes/auth.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Busca libros, guárdalos en tus listas de lectura y propón títulos nuevos. Un moderador revisa cada propuesta antes de publicarla.">
    <title>BookVerse | Catálogo de libros de la comunidad</title>
    <?php // Bootstrap, sus iconos y nuestros estilos ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css?v=<?= filemtime(__DIR__ . '/../assets/css/styles.css') ?>">
    <link rel="stylesheet" href="../assets/css/base/dark.css?v=<?= filemtime(__DIR__ . '/../assets/css/base/dark.css') ?>">
    <?php // El tema va primero, sin defer, para que no parpadee ?>
    <script src="../assets/js/theme.js?v=<?= filemtime(__DIR__ . '/../assets/js/theme.js') ?>"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body class="home-page">
    <?php // Cabecera común ?>
    <?php include '../includes/navbar.php'; ?>

    <main>
        <?php // Portada: foto de fondo, texto, buscador y vídeo ?>
        <section class="home-hero" aria-labelledby="home-title">
            <?php // fetchpriority="high": es la imagen grande, se pide la primera ?>
            <img class="hero-background" src="../assets/img/hero-wood.webp" alt="" width="1920" height="800" fetchpriority="high">
            <div class="hero-content">
                <p class="eyebrow">Catálogo hecho por sus lectores</p>
                <h1 id="home-title">Libros propuestos <em>por sus lectores.</em></h1>
                <p class="lead-text hero-description">Busca por título, guarda lo que quieres leer en tus listas y propón los libros que faltan. Un moderador revisa cada propuesta antes de que entre en el catálogo.</p>
                <?php // El buscador manda la búsqueda al catálogo por GET (?q=...) ?>
                <form class="hero-search-form" role="search" action="catalog.php" method="get">
                    <label class="visually-hidden" for="home-search">Buscar libros por título</label>
                    <input class="form-control" id="home-search" name="q" type="search" maxlength="100" placeholder="Busca un libro por su título">
                    <button class="hero-search-button" type="submit" aria-label="Buscar en el catálogo"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5 20 20"/></svg></button>
                </form>
                <?php // Botones al catálogo y al registro ?>
                <div class="hero-actions d-flex flex-column flex-sm-row flex-sm-wrap align-items-stretch align-items-sm-center gap-3 mt-3">
                    <a class="btn btn-gold" href="catalog.php">Ver el catálogo</a>
                    <a class="btn btn-ghost" href="../auth/register.php">Crear una cuenta</a>
                </div>
            </div>
            <?php // Vídeo de presentación: muted es obligatorio para que autoplay funcione ?>
            <div class="hero-video">
                <video class="video w-100" width="1280" height="720" controls autoplay muted loop playsinline aria-label="Vídeo de presentación de BookVerse">
                    <source src="../assets/video/Videopresentacion.mp4" type="video/mp4">
                </video>
            </div>
        </section>

        <?php // Tres tarjetas con lo que se puede hacer en la web ?>
        <section class="discover-section container" aria-labelledby="discover-title">
            <div class="home-section-header">
                <h2 class="section-title" id="discover-title">Qué puedes hacer en BookVerse</h2>
            </div>
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <article class="box h-100">
                        <h3>Buscar en el catálogo</h3>
                        <p>Filtra por género o busca por título y autor. Cada ficha tiene la descripción del libro y las reseñas de otros lectores.</p>
                        <a href="catalog.php">Ir al catálogo</a>
                    </article>
                </div>
                <div class="col-12 col-md-4">
                    <article class="box h-100">
                        <h3>Organizar tus lecturas</h3>
                        <p>Guarda cada libro como «por leer», «leyendo» o «leído» y cámbialo de lista cuando avances.</p>
                        <a href="my-lists.php">Ver mis listas</a>
                    </article>
                </div>
                <div class="col-12 col-md-4">
                    <article class="box h-100">
                        <h3>Proponer un libro</h3>
                        <p>Si un libro no está en el catálogo, envía su título, autor e ISBN. Aparece en cuanto un moderador lo aprueba.</p>
                        <a href="book-form.php">Proponer un libro</a>
                    </article>
                </div>
            </div>
        </section>

        <?php // Sonido ambiente con sus controles ?>
        <section class="ambient-section" aria-labelledby="ambient-title">
            <div class="home-section-header">
                <h2 class="section-title" id="ambient-title">Sonido ambiente</h2>
                <p>Ponlo de fondo mientras lees.</p>
                <audio class="d-block w-100" src="../assets/audio/sonidoambiente.mp3" controls loop preload="metadata" aria-labelledby="ambient-title"></audio>
            </div>
        </section>
    </main>
    <?php // Pie de página común ?>
    <?php include '../includes/footer.php'; ?>
</body>
</html>
