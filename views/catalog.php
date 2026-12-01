<?php
// Sesión, conexión y funciones de libros y reseñas
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/libros.php';
require_once __DIR__ . '/../includes/resenas.php';

// El administrador no usa el catálogo: lo manda a moderación
verificarAccesoPaginaPublica();

// Filtros que llegan por GET: título (q), género y autor. Se pueden combinar.
// Lo escrito en el buscador de título, sin espacios sobrantes
$busqueda = trim($_GET['q'] ?? '');
// Lo escrito en el buscador de autor
$autorFiltro = trim($_GET['autor'] ?? '');
// Género elegido: un número válido o null
$generoIdFiltro = filter_input(INPUT_GET, 'genero', FILTER_VALIDATE_INT) ?: null;
// ¿Hay algún filtro puesto?
$hayFiltros = $busqueda !== '' || $autorFiltro !== '' || $generoIdFiltro !== null;

// Géneros para el menú lateral
$generos = obtenerGeneros($pdo);
// Libros publicados que cumplen los filtros (los vacíos se pasan como null)
$librosPublicados = obtenerLibrosPublicados(
    $pdo,
    $busqueda !== '' ? $busqueda : null,
    $generoIdFiltro,
    $autorFiltro !== '' ? $autorFiltro : null
);

/**
 * Enlace a un género del catálogo que conserva lo escrito en título y autor.
 *
 * @param int    $generoId
 * @param string $busqueda
 * @param string $autor
 * @return string
 */
function urlGenero(int $generoId, string $busqueda, string $autor): string
{
    // Empieza con el género elegido
    $url = 'catalog.php?genero=' . $generoId;

    // Añade título y autor si se han escrito, codificados para la URL
    if ($busqueda !== '') {
        $url .= '&q=' . urlencode($busqueda);
    }
    if ($autor !== '') {
        $url .= '&autor=' . urlencode($autor);
    }

    return $url;
}

// Aviso que llega después de proponer un libro
$mensajeExito = '';
if (isset($_GET['mensaje']) && $_GET['mensaje'] === 'libro_pendiente') {
    $mensajeExito = "Tu libro está pendiente de verificación.";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Catálogo de libros publicados en BookVerse, con filtros por título, género y autor.">
    <title>Catálogo de libros | BookVerse</title>
    <?php // Bootstrap, sus iconos y nuestros estilos ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css?v=<?= filemtime(__DIR__ . '/../assets/css/styles.css') ?>">
    <link rel="stylesheet" href="../assets/css/base/dark.css?v=<?= filemtime(__DIR__ . '/../assets/css/base/dark.css') ?>">
    <?php // El tema va primero, sin defer, para que no parpadee ?>
    <script src="../assets/js/theme.js?v=<?= filemtime(__DIR__ . '/../assets/js/theme.js') ?>"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body class="panel-page catalog-page">
    <?php // Cabecera común ?>
    <?php include '../includes/navbar.php'; ?>

    <section class="shell">
        <main class="panel">
            <?php
            // Datos del banner: título, texto y cifras
            $banner = [
                'id'     => 'catalog-title',
                'rotulo' => 'Catálogo',
                'titulo' => 'Libros publicados',
                'texto'  => 'Cada libro de esta lista lo propuso un lector y lo aprobó un moderador. Filtra por género o busca por título o autor.',
                'datos'  => [
                    [count($librosPublicados), count($librosPublicados) === 1 ? 'libro' : 'libros'],
                    [count($generos), 'géneros'],
                ],
            ];
            // Pinta el banner con esos datos
            include '../includes/banner.php';
            ?>

            <?php // Aviso verde tras proponer un libro ?>
            <?php if ($mensajeExito !== ''): ?>
                <div class="alert alert-success mx-3 mt-3" role="alert">
                    <?= htmlspecialchars($mensajeExito, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <div class="panel-body">
                <?php // Menú lateral con los géneros ?>
                <aside class="sidebar">
                    <div class="sidebar-head d-flex align-items-center justify-content-between gap-2 mb-3">
                        <h2>Libros por género</h2>
                        <span><a href="catalog.php">Todos</a></span>
                    </div>
                    <nav aria-label="Géneros del catálogo">
                        <?php // Un enlace por género; el elegido va en negrita y con aria-current ?>
                        <?php foreach ($generos as $genero): ?>
                            <a href="<?= htmlspecialchars(urlGenero((int)$genero['id'], $busqueda, $autorFiltro), ENT_QUOTES, 'UTF-8') ?>" <?= $generoIdFiltro === (int)$genero['id'] ? 'class="fw-bold" aria-current="page"' : '' ?>>
                                <?= htmlspecialchars($genero['nombre'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                    <div class="box box-soft">
                        <p>¿Tienes otro libro en mente?</p>
                        <a href="book-form.php">Proponer un libro</a>
                    </div>
                </aside>

                <section class="panel-main" aria-labelledby="results-title">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                        <h2 class="section-title" id="results-title"><?= $hayFiltros ? 'Resultados de la búsqueda' : 'Todos los libros' ?></h2>
                        <?php // Buscador por título y autor ?>
                        <form class="filter-bar" role="search" action="catalog.php" method="get">
                            <input class="form-control" type="search" name="q" maxlength="100" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>" aria-label="Buscar por título" placeholder="Título">
                            <input class="form-control" type="search" name="autor" maxlength="100" value="<?= htmlspecialchars($autorFiltro, ENT_QUOTES, 'UTF-8') ?>" aria-label="Buscar por autor" placeholder="Autor">
                            <?php // Si hay un género elegido, se mantiene al buscar ?>
                            <?php if ($generoIdFiltro !== null): ?>
                                <input type="hidden" name="genero" value="<?= (int)$generoIdFiltro ?>">
                            <?php endif; ?>
                            <button class="btn btn-main" type="submit">Buscar</button>
                            <?php // Botón para quitar los filtros, solo si hay alguno ?>
                            <?php if ($hayFiltros): ?>
                                <a class="btn btn-line" href="catalog.php">Quitar filtros</a>
                            <?php endif; ?>
                        </form>
                    </div>

                    <?php // Sin resultados: aviso y enlace a todos ?>
                    <?php if (empty($librosPublicados)): ?>
                        <div class="alert alert-info" role="status">
                            No hay libros publicados que coincidan con tu búsqueda o filtro.
                            <a href="catalog.php">Ver todos los libros</a>
                        </div>
                    <?php else: ?>
                        <?php // Rejilla de tarjetas, una por libro ?>
                        <div class="book-grid">
                            <?php foreach ($librosPublicados as $libro): ?>
                                <?php // Media del libro, o null si no tiene reseñas ?>
                                <?php $media = $libro['media_valoracion'] !== null ? (float)$libro['media_valoracion'] : null; ?>
                                <a class="book-card-link" href="book.php?id=<?= (int)$libro['id'] ?>">
                                    <article class="book-card">
                                        <?php // Portada subida o de covers/, o null si no hay ?>
                                        <?php $portada = obtenerPortadaLibro($libro['titulo'], (int)$libro['id']); ?>
                                        <?php if ($portada !== null): ?>
                                            <img class="book-cover real-cover"
                                                 src="../assets/img/<?= htmlspecialchars($portada, ENT_QUOTES, 'UTF-8') ?>"
                                                 alt="Portada de <?= htmlspecialchars($libro['titulo'], ENT_QUOTES, 'UTF-8') ?>"
                                                 width="250" height="375" loading="lazy">
                                        <?php else: ?>
                                            <?php // Sin portada: se dibuja una con el título y el autor ?>
                                            <div class="book-cover generated-cover" aria-hidden="true">
                                                <strong><?= htmlspecialchars($libro['titulo'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                <small><?= htmlspecialchars($libro['autor'], ENT_QUOTES, 'UTF-8') ?></small>
                                            </div>
                                        <?php endif; ?>
                                        <div class="book-info">
                                            <span class="tag"><?= htmlspecialchars($libro['genero_nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <h3><?= htmlspecialchars($libro['titulo'], ENT_QUOTES, 'UTF-8') ?></h3>
                                            <p class="book-author"><?= htmlspecialchars($libro['autor'], ENT_QUOTES, 'UTF-8') ?></p>
                                            <p class="book-description"><?= htmlspecialchars($libro['descripcion'], ENT_QUOTES, 'UTF-8') ?></p>
                                            <?php // Estrellas y texto de la media ?>
                                            <div class="book-rating">
                                                <span aria-hidden="true"><?= renderizarEstrellasVisuales($media) ?></span>
                                                <b><?= htmlspecialchars(renderizarTextoMedia($media, (int)$libro['total_resenas']), ENT_QUOTES, 'UTF-8') ?></b>
                                            </div>
                                        </div>
                                    </article>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        </main>
    </section>
    <?php // Pie de página común ?>
    <?php include '../includes/footer.php'; ?>
    <?php // Sonido al pasar de página (módulo JS) ?>
    <script type="module" src="../assets/js/sonido-pag.js?v=<?= filemtime(__DIR__ . '/../assets/js/sonido-pag.js') ?>"></script>
</body>
</html>
