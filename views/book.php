<?php
// Sesión, conexión y funciones de libros, reseñas y listas
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/libros.php';
require_once __DIR__ . '/../includes/resenas.php';
require_once __DIR__ . '/../includes/lista.php';

// Las acciones de esta página (listas y reseñas) son de lector: el administrador vuelve a moderación.
verificarAccesoPaginaPublica();

// Usuario que ha entrado (o null) y su id
$usuarioActual = obtenerUsuarioAutenticado();
$usuarioId = $usuarioActual ? (int)$usuarioActual['id'] : null;

// Id del libro: por la URL o, al enviar un formulario, por POST
$libroId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$libroId && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $libroId = filter_input(INPUT_POST, 'libro_id', FILTER_VALIDATE_INT);
}

// Avisos verde, azul y rojo de la página
$mensajeExito = '';
$mensajeInfo = '';
$mensajeError = '';

// Formularios de la página: añadir a la lista, guardar reseña o borrarla
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = filter_input(INPUT_POST, 'accion', FILTER_DEFAULT);

    // --- Añadir el libro a una lista ---
    if ($accion === 'anadir_lista') {
        // Sin sesión: al login, volviendo a este libro después
        if (!$usuarioId) {
            $destino = obtenerBaseUrl() . '/views/book.php' . ($libroId ? '?id=' . $libroId : '');
            header('Location: ' . obtenerBaseUrl() . '/auth/login.php?redirect=' . urlencode($destino));
            exit;
        }

        // Estado elegido en el desplegable (por defecto «por leer»)
        $estadoElegido = trim((string)(filter_input(INPUT_POST, 'estado') ?? 'quiero_leer'));
        // Solo se puede añadir un libro publicado
        if (!$libroId || obtenerLibroPublicadoPorId($pdo, (int)$libroId) === null) {
            $mensajeError = "No se puede añadir un libro que no está publicado.";
        } else {
            $resLista = anadirLibroLista($pdo, $usuarioId, (int)$libroId, $estadoElegido);
            // Si sale bien, recarga con el aviso (así F5 no vuelve a enviar el formulario)
            if ($resLista['exito']) {
                header("Location: book.php?id={$libroId}&lista=anadido");
                exit;
            }
            // Si ya estaba en la lista, aviso azul
            $mensajeInfo = $resLista['mensaje'];
        }
    } elseif ($accion === 'guardar_resena') {
        // --- Guardar la reseña (nueva o editada) ---
        if (!$usuarioId) {
            $destino = obtenerBaseUrl() . '/views/book.php' . ($libroId ? '?id=' . $libroId : '');
            header('Location: ' . obtenerBaseUrl() . '/auth/login.php?redirect=' . urlencode($destino));
            exit;
        }

        // Puntuación y texto del formulario
        $valoracionForm = filter_input(INPUT_POST, 'valoracion', FILTER_VALIDATE_INT);
        $textoForm = (string)(filter_input(INPUT_POST, 'texto') ?? '');

        if (!$libroId) {
            $mensajeError = "ID de libro no válido.";
        } else {
            // Valida y guarda; si ya tenía reseña, la actualiza
            $res = guardarOActualizarResena($pdo, $libroId, $usuarioId, (int)$valoracionForm, (string)$textoForm);
            if ($res['exito']) {
                header("Location: book.php?id={$libroId}&guardado=1");
                exit;
            }
            $mensajeError = $res['mensaje'];
        }
    } elseif ($accion === 'eliminar_resena') {
        // --- Borrar mi reseña ---
        if (!$usuarioId) {
            header('Location: ' . obtenerBaseUrl() . '/auth/login.php');
            exit;
        }

        // Id de la reseña a borrar
        $resenaId = filter_input(INPUT_POST, 'resena_id', FILTER_VALIDATE_INT);
        if ($resenaId && $libroId) {
            // Solo se borra si la reseña es del usuario
            $res = eliminarResenaPropia($pdo, $resenaId, $usuarioId);
            if ($res['exito']) {
                header("Location: book.php?id={$libroId}&eliminado=1");
                exit;
            }
            $mensajeError = $res['mensaje'];
        }
    }
}

// Avisos que llegan por la URL tras la recarga
if (isset($_GET['guardado'])) {
    $mensajeExito = "Reseña guardada.";
} elseif (isset($_GET['eliminado'])) {
    $mensajeExito = "Tu reseña ha sido eliminada.";
} elseif (isset($_GET['lista']) && $_GET['lista'] === 'anadido') {
    $mensajeExito = "Libro añadido correctamente a tu lista de lecturas.";
}

// El libro, solo si está publicado (si no, null)
$libro = $libroId ? obtenerLibroPublicadoPorId($pdo, $libroId) : null;

// Valores por defecto por si el libro no existe
$resenas = [];
$valoracion = ['total' => 0, 'media' => null];
$miResena = null;

if ($libro !== null) {
    // Reseñas escapadas, media y la reseña del propio usuario
    $resenas = escaparResenasParaVista(obtenerResenasPorLibro($pdo, (int)$libro['id']));
    $valoracion = obtenerMediaValoracion($pdo, (int)$libro['id']);
    $miResena = $usuarioId ? obtenerResenaDeUsuario($pdo, (int)$libro['id'], $usuarioId) : null;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Consulta detalles, sinopsis y reseñas de libros publicados en BookVerse.">
    <?php // Título de la pestaña: el del libro o «no disponible» ?>
    <title><?= $libro ? htmlspecialchars($libro['titulo'], ENT_QUOTES, 'UTF-8') . ' | BookVerse' : 'Libro no disponible | BookVerse' ?></title>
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
<body class="panel-page detail-page">
    <?php // Cabecera común ?>
    <?php include '../includes/navbar.php'; ?>

    <section class="shell">
        <main class="panel">
            <?php // Avisos verde, azul y rojo, si los hay ?>
            <?php if (!empty($mensajeExito)): ?>
                <div class="alert alert-success m-3" role="alert">
                    <?= htmlspecialchars($mensajeExito, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($mensajeInfo)): ?>
                <div class="alert alert-info m-3" role="alert">
                    <?= htmlspecialchars($mensajeInfo, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($mensajeError)): ?>
                <div class="alert alert-danger m-3" role="alert">
                    <?= htmlspecialchars($mensajeError, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <?php // Libro inexistente o sin publicar: aviso y vuelta al catálogo ?>
            <?php if ($libro === null): ?>
                <div class="p-4">
                    <div class="alert alert-warning" role="alert">
                        Este libro no existe o aún está pendiente de verificación.
                    </div>
                    <a class="btn btn-line" href="catalog.php">Volver al catálogo</a>
                </div>
            <?php else: ?>
                <div>
                    <article>
                        <div class="panel-body panel-body-aside">
                            <div class="panel-main">
                                <?php // Migas de pan: Catálogo > género > libro ?>
                                <nav class="breadcrumbs" aria-label="Ruta de navegación">
                                    <a href="catalog.php">Catálogo</a><span></span>
                                    <a href="catalog.php?genero=<?= (int)$libro['genero_id'] ?>"><?= htmlspecialchars($libro['genero_nombre'], ENT_QUOTES, 'UTF-8') ?></a><span></span>
                                    <b><?= htmlspecialchars($libro['titulo'], ENT_QUOTES, 'UTF-8') ?></b>
                                </nav>
                                <div class="book-summary">
                                    <?php // Portada (si no hay, el logo) ?>
                                    <div class="detail-cover">
                                        <img class="illustrated-cover"
                                             src="../assets/img/<?= htmlspecialchars(obtenerPortadaLibro($libro['titulo'], (int)$libro['id']) ?? 'logo.svg', ENT_QUOTES, 'UTF-8') ?>"
                                             alt="Portada de <?= htmlspecialchars($libro['titulo'], ENT_QUOTES, 'UTF-8') ?>">
                                    </div>
                                    <div class="summary-info">
                                        <h1><?= htmlspecialchars($libro['titulo'], ENT_QUOTES, 'UTF-8') ?></h1>
                                        <small><?= htmlspecialchars($libro['autor'], ENT_QUOTES, 'UTF-8') ?></small>
                                        <?php // Lector con sesión: formulario para añadirlo a una lista ?>
                                        <?php if ($usuarioId && !esAdmin()): ?>
                                            <form method="post" action="book.php?id=<?= (int)$libro['id'] ?>" class="d-flex flex-wrap gap-2 align-items-center mb-2">
                                                <input type="hidden" name="accion" value="anadir_lista">
                                                <input type="hidden" name="libro_id" value="<?= (int)$libro['id'] ?>">
                                                <label class="visually-hidden" for="list-status">Estado de lectura</label>
                                                <select name="estado" id="list-status" class="form-select form-select-sm w-auto">
                                                    <option value="quiero_leer">Por leer</option>
                                                    <option value="leyendo">Leyendo ahora</option>
                                                    <option value="leido">Leído</option>
                                                </select>
                                                <button class="btn btn-main" type="submit">Añadir a mi lista</button>
                                            </form>
                                        <?php elseif (!$usuarioId): ?>
                                            <?php // Sin sesión: el botón lleva al login ?>
                                            <a href="<?= htmlspecialchars(obtenerBaseUrl(), ENT_QUOTES, 'UTF-8') ?>/auth/login.php?redirect=<?= urlencode(obtenerBaseUrl() . '/views/book.php?id=' . (int)$libro['id']) ?>" class="btn btn-main text-decoration-none d-inline-flex align-items-center justify-content-center mb-2">
                                                Añadir a mi lista
                                            </a>
                                        <?php endif; ?>
                                        <?php // Botón que abre la ventana de reseña (o lleva al login sin sesión) ?>
                                        <?php if ($usuarioId): ?>
                                            <button class="btn btn-line" type="button" data-bs-toggle="modal" data-bs-target="#review-modal">
                                                <?= $miResena ? 'Editar mi reseña' : 'Añadir reseña' ?>
                                            </button>
                                        <?php else: ?>
                                            <a href="<?= htmlspecialchars(obtenerBaseUrl(), ENT_QUOTES, 'UTF-8') ?>/auth/login.php?redirect=<?= urlencode(obtenerBaseUrl() . '/views/book.php?id=' . (int)$libro['id']) ?>" class="btn btn-line text-decoration-none d-inline-flex align-items-center justify-content-center">
                                                Añadir reseña
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php // Descripción; nl2br mantiene los saltos de línea ?>
                                <section class="synopsis">
                                    <h2>Descripción</h2>
                                    <p><?= nl2br(htmlspecialchars($libro['descripcion'], ENT_QUOTES, 'UTF-8')) ?></p>
                                </section>
                            </div>
                            <?php // Columna lateral: datos, media y reseñas ?>
                            <aside class="sidebar detail-sidebar">
                                <h2>Detalles del libro</h2>
                                <dl>
                                    <dt>ISBN</dt><dd><?= htmlspecialchars($libro['isbn'], ENT_QUOTES, 'UTF-8') ?></dd>
                                    <dt>Género</dt><dd><?= htmlspecialchars($libro['genero_nombre'], ENT_QUOTES, 'UTF-8') ?></dd>
                                </dl>
                                <?php // Media con coma decimal y sus estrellas ?>
                                <div class="rating-section">
                                    <h2>Valoraciones</h2>
                                    <div class="average-rating">
                                        <strong><?= $valoracion['media'] !== null ? number_format($valoracion['media'], 1, ',', '.') : 'Sin valorar' ?></strong>
                                        <span aria-hidden="true"><?= renderizarEstrellasVisuales($valoracion['media']) ?></span>
                                    </div>
                                    <p class="ratings-note"><?= (int)$valoracion['total'] ?> <?= (int)$valoracion['total'] === 1 ? 'reseña' : 'reseñas' ?></p>
                                </div>
                                <section class="reviews">
                                    <div class="reviews-header mb-3">
                                        <h2>Reseñas de la comunidad</h2>
                                    </div>
                                    <?php // Sin reseñas: aviso; con reseñas: una por bloque ?>
                                    <?php if (empty($resenas)): ?>
                                        <p class="text-muted small">Todavía nadie ha reseñado este libro.</p>
                                    <?php else: ?>
                                        <?php foreach ($resenas as $r): ?>
                                            <article>
                                                <div class="profile-avatar" aria-hidden="true"></div>
                                                <div>
                                                    <?php // Nombre y texto ya vienen escapados de escaparResenasParaVista ?>
                                                    <strong><?= $r['usuario_nombre'] ?></strong>
                                                    <div><span class="d-inline-block" aria-hidden="true"><?= renderizarEstrellasVisuales((float)$r['valoracion']) ?></span><span class="visually-hidden"><?= (int)$r['valoracion'] ?> de 5</span></div>
                                                    <p><?= $r['texto_formateado'] ?></p>
                                                    <?php // Solo el autor de la reseña ve el botón de borrarla ?>
                                                    <?php if ($usuarioId && $r['usuario_id'] === $usuarioId): ?>
                                                        <form method="POST" action="book.php?id=<?= (int)$libro['id'] ?>" data-confirm="¿Seguro que deseas eliminar tu reseña?" class="mt-1">
                                                            <input type="hidden" name="accion" value="eliminar_resena">
                                                            <input type="hidden" name="resena_id" value="<?= $r['id'] ?>">
                                                            <input type="hidden" name="libro_id" value="<?= (int)$libro['id'] ?>">
                                                            <button type="submit" class="btn btn-sm btn-link text-danger p-0 border-0 small">Eliminar mi reseña</button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </article>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </section>
                            </aside>
                        </div>

                        <?php // Ventana (modal de Bootstrap) para escribir o editar la reseña ?>
                        <?php if ($usuarioId): ?>
                            <div class="modal fade" id="review-modal" tabindex="-1" aria-labelledby="review-modal-label" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="review-modal-label"><?= $miResena ? 'Editar mi reseña' : 'Añadir reseña' ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                        </div>
                                        <form method="POST" action="book.php?id=<?= (int)$libro['id'] ?>" id="review-form" novalidate>
                                            <input type="hidden" name="accion" value="guardar_resena">
                                            <input type="hidden" name="libro_id" value="<?= (int)$libro['id'] ?>">
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label for="review-rating" class="form-label">Puntuación</label>
                                                    <select name="valoracion" id="review-rating" class="form-select" required>
                                                        <?php // Puntuación actual, o 5 si la reseña es nueva ?>
                                                        <?php $miVal = $miResena['valoracion'] ?? 5; ?>
                                                        <option value="5" <?= $miVal == 5 ? 'selected' : '' ?>>★★★★★ (5 estrellas - Obra maestra)</option>
                                                        <option value="4" <?= $miVal == 4 ? 'selected' : '' ?>>★★★★☆ (4 estrellas - Muy bueno)</option>
                                                        <option value="3" <?= $miVal == 3 ? 'selected' : '' ?>>★★★☆☆ (3 estrellas - Bueno)</option>
                                                        <option value="2" <?= $miVal == 2 ? 'selected' : '' ?>>★★☆☆☆ (2 estrellas - Regular)</option>
                                                        <option value="1" <?= $miVal == 1 ? 'selected' : '' ?>>★☆☆☆☆ (1 estrella - No me gustó)</option>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label for="review-text" class="form-label">Tu opinión</label>
                                                    <?php // Texto de 5 a 1000 caracteres, igual que en el servidor ?>
                                                    <textarea name="texto" id="review-text" class="form-control" rows="4" placeholder="Escribe al menos 5 caracteres sobre lo que te ha parecido..." minlength="5" maxlength="1000" required><?= htmlspecialchars($miResena['texto'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-line" data-bs-dismiss="modal">Cancelar</button>
                                                <button type="submit" class="btn btn-main"><?= $miResena ? 'Actualizar reseña' : 'Publicar reseña' ?></button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </article>
                </div>
            <?php endif; ?>
        </main>
    </section>
    <?php // Pie de página común ?>
    <?php include '../includes/footer.php'; ?>
</body>
</html>
