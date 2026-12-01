<?php
// Sesión, conexión y funciones de listas y libros
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/lista.php';
require_once __DIR__ . '/../includes/libros.php';

// Sin sesión no se puede entrar: al login, volviendo aquí después
exigirSesion(obtenerBaseUrl() . '/views/my-lists.php');

// Usuario que ha entrado y su id
$usuarioActual = obtenerUsuarioAutenticado();
$usuarioId = (int)$usuarioActual['id'];

// Filtros de la lista que llegan por GET: título (q), género y autor
$busqueda = trim($_GET['q'] ?? '');
$autorFiltro = trim($_GET['autor'] ?? '');
$generoIdFiltro = filter_input(INPUT_GET, 'genero', FILTER_VALIDATE_INT) ?: null;
$hayFiltros = $busqueda !== '' || $autorFiltro !== '' || $generoIdFiltro !== null;
// Géneros para el desplegable del filtro
$generos = obtenerGeneros($pdo);

// Avisos verde y rojo de la página
$mensajeExito = '';
$mensajeError = '';

// Formularios de cambiar estado o quitar libro
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Se vuelve a comprobar la sesión antes de cambiar nada
    exigirSesion(obtenerBaseUrl() . '/views/my-lists.php');

    // Qué acción se pide y sobre qué libro
    $accion = (string)(filter_input(INPUT_POST, 'accion') ?? '');
    $libroId = filter_input(INPUT_POST, 'libro_id', FILTER_VALIDATE_INT);

    // Sin un id válido no se hace nada
    if (!$libroId || $libroId <= 0) {
        $mensajeError = "Libro no válido.";
    } elseif ($accion === 'cambiar_estado') {
        // Cambiar el estado del libro en la lista
        $nuevoEstado = trim((string)(filter_input(INPUT_POST, 'estado') ?? ''));
        $res = editarEstadoLibro($pdo, $usuarioId, (int)$libroId, $nuevoEstado);
        // Si sale bien, recarga con el aviso (así F5 no vuelve a enviar el formulario)
        if ($res['exito']) {
            header('Location: my-lists.php?mensaje=estado_actualizado');
            exit;
        }
        $mensajeError = $res['mensaje'];
    } elseif ($accion === 'eliminar_lista') {
        // Quitar el libro de la lista
        $res = eliminarLibroLista($pdo, $usuarioId, (int)$libroId);
        if ($res['exito']) {
            header('Location: my-lists.php?mensaje=libro_eliminado');
            exit;
        }
        $mensajeError = $res['mensaje'];
    }
}

// Avisos que llegan por la URL tras la recarga
if (isset($_GET['mensaje'])) {
    if ($_GET['mensaje'] === 'estado_actualizado') {
        $mensajeExito = "Estado de lectura actualizado correctamente.";
    } elseif ($_GET['mensaje'] === 'libro_eliminado') {
        $mensajeExito = "Libro eliminado de tu lista.";
    }
}

// Libros de la lista que cumplen los filtros
$listaUsuario = obtenerListaUsuario(
    $pdo,
    $usuarioId,
    $busqueda !== '' ? $busqueda : null,
    $generoIdFiltro,
    $autorFiltro !== '' ? $autorFiltro : null
);

// Se reparten en tres grupos según su estado
$listasAgrupadas = [
    'quiero_leer' => [],
    'leyendo'     => [],
    'leido'       => []
];

foreach ($listaUsuario as $item) {
    $estado = $item['estado'] ?? '';
    if (isset($listasAgrupadas[$estado])) {
        $listasAgrupadas[$estado][] = $item;
    }
}

// Título, descripción e id de cada grupo
$gruposConfig = [
    'quiero_leer' => [
        'id'          => 'list-to-read',
        'titulo'      => 'Por leer',
        'descripcion' => 'Libros que quieres empezar.'
    ],
    'leyendo' => [
        'id'          => 'list-reading',
        'titulo'      => 'Leyendo ahora',
        'descripcion' => 'Libros que tienes a medias.'
    ],
    'leido' => [
        'id'          => 'list-read',
        'titulo'      => 'Leídos',
        'descripcion' => 'Libros que ya terminaste.'
    ]
];

// Los contadores cuentan toda la biblioteca, no solo lo que pasa el filtro.
$listaCompleta = $hayFiltros ? obtenerListaUsuario($pdo, $usuarioId) : $listaUsuario;
// Cuenta cuántos libros hay en cada estado
$totalesPorEstado = ['quiero_leer' => 0, 'leyendo' => 0, 'leido' => 0];
foreach ($listaCompleta as $item) {
    if (isset($totalesPorEstado[$item['estado']])) {
        $totalesPorEstado[$item['estado']]++;
    }
}
// Total de libros guardados
$totalGuardados = count($listaCompleta);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Organiza tus próximas lecturas y vuelve a los libros que más te gustan en BookVerse.">
    <title>Mis listas | BookVerse</title>
    <?php // Bootstrap, sus iconos y nuestros estilos ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css?v=<?= filemtime(__DIR__ . '/../assets/css/styles.css') ?>">
    <link rel="stylesheet" href="../assets/css/base/dark.css?v=<?= filemtime(__DIR__ . '/../assets/css/base/dark.css') ?>">
    <?php // El tema va primero, sin defer, para que no parpadee ?>
    <script src="../assets/js/theme.js?v=<?= filemtime(__DIR__ . '/../assets/js/theme.js') ?>"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php // Validación y confirmaciones (módulo JS) ?>
    <script type="module" src="../assets/js/form-validations.js?v=<?= filemtime(__DIR__ . '/../assets/js/form-validations.js') ?>"></script>
</head>
<body class="panel-page lists-page">
    <?php // Cabecera común ?>
    <?php include '../includes/navbar.php'; ?>

    <section class="shell">
        <main class="panel">
            <?php
            // Datos del banner: cifras por estado y botón al catálogo
            $banner = [
                'id'     => 'lists-title',
                'rotulo' => 'Tu espacio lector',
                'titulo' => 'Mis listas',
                'texto'  => 'Organiza tus lecturas por estado: por leer, leyendo ahora o leídos.',
                'datos'  => [
                    [$totalesPorEstado['quiero_leer'] ?? 0, 'por leer'],
                    [$totalesPorEstado['leyendo'] ?? 0, 'leyendo ahora'],
                    [$totalesPorEstado['leido'] ?? 0, 'leídos'],
                ],
                'accion' => ['catalog.php', 'Buscar libros en el catálogo'],
            ];
            // Pinta el banner
            include '../includes/banner.php';
            ?>

            <div class="panel-body">
                <?php // Menú lateral con el total y un enlace a cada lista ?>
                <aside class="sidebar">
                    <h2>Tu biblioteca</h2>
                    <nav aria-label="Navegar por mis listas">
                        <a class="is-selected" href="#all-lists">
                            <span>Todas mis listas</span>
                            <b><?= $totalGuardados ?></b>
                        </a>
                        <?php foreach ($gruposConfig as $clave => $cfg): ?>
                            <a href="#<?= htmlspecialchars($cfg['id'], ENT_QUOTES, 'UTF-8') ?>">
                                <span><?= htmlspecialchars($cfg['titulo'], ENT_QUOTES, 'UTF-8') ?></span>
                                <b><?= $totalesPorEstado[$clave] ?? 0 ?></b>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                </aside>

                <section class="panel-main" id="all-lists" aria-label="Tus listas de lectura">
                    <?php // Filtros por título, género y autor ?>
                    <form class="filter-bar mb-4" role="search" action="my-lists.php" method="get">
                        <input class="form-control" type="search" name="q" maxlength="100" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>" aria-label="Buscar en tus listas por título" placeholder="Título">
                        <select class="form-select" name="genero" aria-label="Filtrar tus listas por género">
                            <option value="">Todos los géneros</option>
                            <?php foreach ($generos as $genero): ?>
                                <option value="<?= (int)$genero['id'] ?>" <?= $generoIdFiltro === (int)$genero['id'] ? 'selected' : '' ?>><?= htmlspecialchars($genero['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input class="form-control" type="search" name="autor" maxlength="100" value="<?= htmlspecialchars($autorFiltro, ENT_QUOTES, 'UTF-8') ?>" aria-label="Buscar en tus listas por autor" placeholder="Autor">
                        <button class="btn btn-main" type="submit">Buscar</button>
                        <?php if ($hayFiltros): ?>
                            <a class="btn btn-line" href="my-lists.php">Quitar filtros</a>
                        <?php endif; ?>
                    </form>

                    <?php // Avisos verde y rojo, si los hay ?>
                    <?php if ($mensajeExito !== ''): ?>
                        <div class="alert alert-success" role="alert">
                            <?= htmlspecialchars($mensajeExito, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($mensajeError !== ''): ?>
                        <div class="alert alert-danger" role="alert">
                            <?= htmlspecialchars($mensajeError, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <?php // Una tarjeta por lista: por leer, leyendo y leídos ?>
                    <div class="list-grid">
                        <?php foreach ($gruposConfig as $claveEstado => $cfg): ?>
                            <?php $librosGrupo = $listasAgrupadas[$claveEstado]; ?>
                            <article class="box" id="<?= htmlspecialchars($cfg['id'], ENT_QUOTES, 'UTF-8') ?>">
                                <header class="list-card-header d-flex align-items-start justify-content-between gap-2 mb-3">
                                    <div>
                                        <h2><?= htmlspecialchars($cfg['titulo'], ENT_QUOTES, 'UTF-8') ?></h2>
                                        <p><?= htmlspecialchars($cfg['descripcion'], ENT_QUOTES, 'UTF-8') ?></p>
                                    </div>
                                    <span class="tag"><?= count($librosGrupo) ?> <?= count($librosGrupo) === 1 ? 'libro' : 'libros' ?></span>
                                </header>

                                <div class="list-books">
                                    <?php // Lista vacía: el mensaje cambia si hay filtros ?>
                                    <?php if (empty($librosGrupo)): ?>
                                        <p class="text-muted small mb-0"><?= $hayFiltros
                                            ? 'Ningún libro de esta lista coincide con la búsqueda.'
                                            : 'Esta lista está vacía. Añade libros desde su ficha en el catálogo.' ?></p>
                                    <?php else: ?>
                                        <?php // Un elemento por libro: portada, título, autor y acciones ?>
                                        <?php foreach ($librosGrupo as $item): ?>
                                            <div class="list-item">
                                                <a class="list-book" href="book.php?id=<?= (int)$item['libro_id'] ?>">
                                                    <?php // Portada pequeña; si no hay, el logo ?>
                                                    <img class="cover-thumbnail"
                                                         src="../assets/img/<?= htmlspecialchars(obtenerPortadaLibro($item['titulo'], (int)$item['libro_id']) ?? 'logo.svg', ENT_QUOTES, 'UTF-8') ?>"
                                                         alt="" loading="lazy">
                                                    <span class="thumbnail-info">
                                                        <strong><?= htmlspecialchars($item['titulo'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                        <small><?= htmlspecialchars($item['autor'], ENT_QUOTES, 'UTF-8') ?></small>
                                                    </span>
                                                </a>
                                                <div class="list-actions d-flex align-items-center gap-2">
                                                    <?php // Cambiar estado: data-autosave lo envía solo al cambiar el desplegable ?>
                                                    <form method="post" action="my-lists.php" class="d-flex gap-1 align-items-center" data-autosave>
                                                        <input type="hidden" name="accion" value="cambiar_estado">
                                                        <input type="hidden" name="libro_id" value="<?= (int)$item['libro_id'] ?>">
                                                        <select name="estado" class="form-select form-select-sm" aria-label="Cambiar estado de <?= htmlspecialchars($item['titulo'], ENT_QUOTES, 'UTF-8') ?>">
                                                            <option value="quiero_leer" <?= $item['estado'] === 'quiero_leer' ? 'selected' : '' ?>>Por leer</option>
                                                            <option value="leyendo" <?= $item['estado'] === 'leyendo' ? 'selected' : '' ?>>Leyendo ahora</option>
                                                            <option value="leido" <?= $item['estado'] === 'leido' ? 'selected' : '' ?>>Leído</option>
                                                        </select>
                                                        <?php // Sin JavaScript aparece un botón para guardar ?>
                                                        <noscript><button type="submit" class="btn btn-sm btn-line">Guardar</button></noscript>
                                                    </form>
                                                    <?php // Quitar: data-confirm pide confirmación antes de enviar ?>
                                                    <form method="post" action="my-lists.php" data-confirm="¿Quitar este libro de tu lista?">
                                                        <input type="hidden" name="accion" value="eliminar_lista">
                                                        <input type="hidden" name="libro_id" value="<?= (int)$item['libro_id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger-solid">Quitar</button>
                                                    </form>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>
        </main>
    </section>
    <?php // Pie de página común ?>
    <?php include '../includes/footer.php'; ?>
</body>
</html>
