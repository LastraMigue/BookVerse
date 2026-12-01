<?php
// Sesión, conexión y funciones de libros
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/libros.php';

// Solo el administrador puede entrar
exigirAdmin();

// Avisos verde y rojo
$mensajeExito = '';
$mensajeError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Cada acción POST vuelve a comprobar el rol en el servidor.
    exigirAdmin();

    // Qué acción se pide y sobre qué libro
    $accion = (string)(filter_input(INPUT_POST, 'accion') ?? '');
    $libroId = filter_input(INPUT_POST, 'libro_id', FILTER_VALIDATE_INT);

    // Sin un id válido no se hace nada
    if (!$libroId || $libroId <= 0) {
        $mensajeError = "ID de libro no válido.";
    } elseif ($accion === 'eliminar_libro') {
        // Eliminar: borra el libro con sus reseñas y listas
        $res = eliminarLibroCompleto($pdo, (int)$libroId);
        if ($res['exito']) {
            header('Location: administration.php?mensaje=libro_eliminado#published');
            exit;
        }
        $mensajeError = $res['mensaje'];
    } elseif ($accion === 'aprobar' || $accion === 'rechazar') {
        // Aprobar o rechazar la propuesta
        $res = moderarLibro($pdo, (int)$libroId, $accion);
        if ($res['exito']) {
            $destino = $accion === 'aprobar' ? 'libro_aprobado#published' : 'libro_rechazado#pending';
            header('Location: administration.php?mensaje=' . $destino);
            exit;
        }
        $mensajeError = $res['mensaje'];
    } else {
        // Cualquier otra acción no se acepta
        $mensajeError = "Acción no válida.";
    }
}

// Texto de cada aviso que puede llegar por la URL
$mensajesExito = [
    'libro_actualizado' => 'Los datos del libro se han actualizado correctamente.',
    'libro_eliminado'   => 'Libro eliminado correctamente junto con sus reseñas y listas.',
    'libro_aprobado'    => 'Propuesta aprobada: el libro ya aparece en el catálogo.',
    'libro_rechazado'   => 'Propuesta rechazada: no se publicará en el catálogo.',
];
// Si el mensaje no está en la lista, no se enseña nada
$mensajeExito = $mensajesExito[$_GET['mensaje'] ?? ''] ?? '';

// Aviso rojo cuando book-form no encuentra el libro
if (isset($_GET['error']) && $_GET['error'] === 'libro_no_encontrado') {
    $mensajeError = "No se encontró el libro solicitado.";
}

// Propuestas pendientes y libros publicados
$librosPendientes = obtenerLibrosPendientes($pdo);
$librosPublicados = obtenerLibrosPublicados($pdo);

/**
 * Fecha corta en español, «15 nov. 2026», sin depender de la configuración regional del servidor.
 *
 * @param string $fecha Fecha de la base de datos (Y-m-d H:i:s).
 * @return string
 */
function fechaCorta(string $fecha): string
{
    // Abreviaturas de los meses
    $meses = ['ene.', 'feb.', 'mar.', 'abr.', 'may.', 'jun.', 'jul.', 'ago.', 'sept.', 'oct.', 'nov.', 'dic.'];
    // Convierte la fecha en una marca de tiempo
    $marca = strtotime($fecha);
    // Día, mes abreviado y año
    return date('j', $marca) . ' ' . $meses[(int)date('n', $marca) - 1] . ' ' . date('Y', $marca);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Revisa las propuestas de libros de BookVerse.">
    <title>Administración | BookVerse</title>
    <?php // Bootstrap, sus iconos y nuestros estilos ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css?v=<?= filemtime(__DIR__ . '/../assets/css/styles.css') ?>">
    <link rel="stylesheet" href="../assets/css/base/dark.css?v=<?= filemtime(__DIR__ . '/../assets/css/base/dark.css') ?>">
    <?php // El tema va primero, sin defer, para que no parpadee ?>
    <script src="../assets/js/theme.js?v=<?= filemtime(__DIR__ . '/../assets/js/theme.js') ?>"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php // Confirmaciones antes de rechazar o eliminar (módulo JS) ?>
    <script type="module" src="../assets/js/form-validations.js?v=<?= filemtime(__DIR__ . '/../assets/js/form-validations.js') ?>"></script>
</head>
<body class="panel-page admin-page">
    <?php // Cabecera común ?>
    <?php include '../includes/navbar.php'; ?>

    <section class="shell">
        <main class="panel">
            <?php
            // Datos del banner: cifras de pendientes y publicados
            $banner = [
                'id'     => 'moderation-title',
                'rotulo' => 'Revisión de contenido',
                'titulo' => 'Panel de moderación',
                'texto'  => 'Revisa las propuestas nuevas y mantén al día el catálogo.',
                'datos'  => [
                    [count($librosPendientes), 'pendientes'],
                    [count($librosPublicados), 'publicados'],
                ],
            ];
            // Pinta el banner
            include '../includes/banner.php';
            ?>

            <div class="panel-body">
                <?php // Menú lateral con las dos secciones y sus cifras ?>
                <aside class="sidebar">
                    <h2>Administración</h2>
                    <p class="sidebar-text">Gestiona las propuestas de la comunidad.</p>
                    <nav aria-label="Secciones de administración">
                        <a class="is-selected" href="#pending">
                            <span>Por revisar</span>
                            <b><?= count($librosPendientes) ?></b>
                        </a>
                        <a href="#published">
                            <span>Libros publicados</span>
                            <b><?= count($librosPublicados) ?></b>
                        </a>
                    </nav>
                </aside>

                <div class="panel-main">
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
                    <?php // Sección de propuestas pendientes ?>
                    <section id="pending" aria-labelledby="pending-title">
                        <div class="moderation-list-header d-flex align-items-start align-items-sm-center justify-content-between gap-3 mb-3">
                            <div>
                                <h2 class="section-title" id="pending-title">Propuestas pendientes</h2>
                                <p>Comprueba los datos antes de aprobar, editar o rechazar cada libro.</p>
                            </div>
                            <span class="tag tag-warning">Pendiente de revisión</span>
                        </div>

                        <?php // Sin propuestas: aviso; con propuestas: una tarjeta por libro ?>
                        <?php if (empty($librosPendientes)): ?>
                            <div class="alert alert-info" role="status">
                                No hay propuestas pendientes de revisar.
                            </div>
                        <?php else: ?>
                            <?php foreach ($librosPendientes as $libro): ?>
                                <?php // Título escapado una vez, se usa dos veces ?>
                                <?php $tituloSeguro = htmlspecialchars($libro['titulo'], ENT_QUOTES, 'UTF-8'); ?>
                                <article class="box moderation-card">
                                    <?php // Miniatura de la portada (si no hay, el logo) ?>
                                    <img class="cover-thumbnail" src="../assets/img/<?= htmlspecialchars(obtenerPortadaLibro($libro['titulo'], (int)$libro['id']) ?? 'logo.svg', ENT_QUOTES, 'UTF-8') ?>" alt="" width="40" height="54">
                                    <div class="moderation-info">
                                        <div class="title-and-status d-flex flex-wrap align-items-center gap-2">
                                            <h3><?= $tituloSeguro ?></h3>
                                            <span class="tag tag-warning">Pendiente</span>
                                        </div>
                                        <p class="moderation-author"><?= htmlspecialchars($libro['autor'], ENT_QUOTES, 'UTF-8') ?></p>
                                        <p class="moderation-detail"><strong>ISBN</strong> <?= htmlspecialchars($libro['isbn'], ENT_QUOTES, 'UTF-8') ?><span aria-hidden="true"> · </span><?= htmlspecialchars($libro['genero_nombre'], ENT_QUOTES, 'UTF-8') ?></p>
                                        <p class="moderation-origin">Propuesto por <strong><?= htmlspecialchars($libro['propuesto_por'], ENT_QUOTES, 'UTF-8') ?></strong><span aria-hidden="true">·</span><?= htmlspecialchars(fechaCorta($libro['fecha_envio']), ENT_QUOTES, 'UTF-8') ?></p>
                                    </div>
                                    <?php // Acciones: aprobar, editar y rechazar (este pide confirmación) ?>
                                    <div class="moderation-actions d-flex flex-shrink-0 flex-wrap justify-content-start justify-content-sm-end gap-2" aria-label="Acciones para <?= $tituloSeguro ?>">
                                        <form method="post" action="administration.php" class="d-inline">
                                            <input type="hidden" name="accion" value="aprobar">
                                            <input type="hidden" name="libro_id" value="<?= (int)$libro['id'] ?>">
                                            <button class="btn btn-sm btn-ok" type="submit">Aprobar</button>
                                        </form>
                                        <a class="btn btn-sm btn-line" href="book-form.php?edit_id=<?= (int)$libro['id'] ?>">Editar</a>
                                        <form method="post" action="administration.php" class="d-inline" data-confirm="¿Rechazar esta propuesta? No se publicará en el catálogo.">
                                            <input type="hidden" name="accion" value="rechazar">
                                            <input type="hidden" name="libro_id" value="<?= (int)$libro['id'] ?>">
                                            <button class="btn btn-sm btn-danger-solid" type="submit">Rechazar</button>
                                        </form>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </section>

                    <?php // Sección de libros publicados ?>
                    <section class="mt-5" id="published" aria-labelledby="published-title">
                        <div class="moderation-list-header d-flex align-items-start align-items-sm-center justify-content-between gap-3 mb-3">
                            <div>
                                <h2 class="section-title" id="published-title">Libros publicados</h2>
                                <p>Edita los datos de un libro o elimínalo si ya no debe estar en el catálogo.</p>
                            </div>
                            <span class="tag tag-success">En catálogo</span>
                        </div>

                        <?php if (empty($librosPublicados)): ?>
                            <div class="alert alert-info" role="alert">
                                No hay libros publicados en el catálogo.
                            </div>
                        <?php else: ?>
                            <?php foreach ($librosPublicados as $libro): ?>
                                <article class="box moderation-card">
                                    <img class="cover-thumbnail" src="../assets/img/<?= htmlspecialchars(obtenerPortadaLibro($libro['titulo'], (int)$libro['id']) ?? 'logo.svg', ENT_QUOTES, 'UTF-8') ?>" alt="" width="40" height="54">
                                    <div class="moderation-info">
                                        <div class="title-and-status d-flex flex-wrap align-items-center gap-2">
                                            <h3><?= htmlspecialchars($libro['titulo'], ENT_QUOTES, 'UTF-8') ?></h3>
                                            <span class="tag tag-success">Publicado</span>
                                        </div>
                                        <p class="moderation-author"><?= htmlspecialchars($libro['autor'], ENT_QUOTES, 'UTF-8') ?></p>
                                        <p class="moderation-detail"><strong>ISBN</strong> <?= htmlspecialchars($libro['isbn'], ENT_QUOTES, 'UTF-8') ?></p>
                                    </div>
                                    <?php // Acciones: editar y eliminar (este pide confirmación) ?>
                                    <div class="moderation-actions d-flex flex-shrink-0 flex-wrap justify-content-start justify-content-sm-end gap-2" aria-label="Acciones para <?= htmlspecialchars($libro['titulo'], ENT_QUOTES, 'UTF-8') ?>">
                                        <a class="btn btn-sm btn-line" href="book-form.php?edit_id=<?= (int)$libro['id'] ?>">Editar</a>
                                        <form method="post" action="administration.php" data-confirm="¿Seguro que deseas eliminar este libro? También se borrarán sus reseñas y sus entradas en listas de lectura." class="d-inline">
                                            <input type="hidden" name="accion" value="eliminar_libro">
                                            <input type="hidden" name="libro_id" value="<?= (int)$libro['id'] ?>">
                                            <button class="btn btn-sm btn-danger-solid" type="submit">Eliminar</button>
                                        </form>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </section>
                </div>
            </div>
        </main>
    </section>
    <?php // Pie de página común ?>
    <?php include '../includes/footer.php'; ?>
</body>
</html>
