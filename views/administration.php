<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/libros.php';

exigirAdmin();

$mensajeExito = '';
$mensajeError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Cada acción POST vuelve a comprobar el rol en el servidor.
    exigirAdmin();

    $accion = (string)(filter_input(INPUT_POST, 'accion') ?? '');
    if ($accion === 'eliminar_libro') {
        $libroId = filter_input(INPUT_POST, 'libro_id', FILTER_VALIDATE_INT);
        if (!$libroId || $libroId <= 0) {
            $mensajeError = "ID de libro no válido.";
        } else {
            $res = eliminarLibroCompleto($pdo, (int)$libroId);
            if ($res['exito']) {
                header('Location: administration.php?mensaje=libro_eliminado#published');
                exit;
            }
            $mensajeError = $res['mensaje'];
        }
    }
}

if (isset($_GET['mensaje'])) {
    if ($_GET['mensaje'] === 'libro_actualizado') {
        $mensajeExito = "Los datos del libro se han actualizado correctamente.";
    } elseif ($_GET['mensaje'] === 'libro_eliminado') {
        $mensajeExito = "Libro eliminado correctamente junto con sus reseñas y listas.";
    }
}

if (isset($_GET['error']) && $_GET['error'] === 'libro_no_encontrado') {
    $mensajeError = "No se encontró el libro publicado solicitado.";
}

$librosPublicados = obtenerLibrosPublicados($pdo);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Revisa las propuestas de libros de BookVerse.">
    <title>Administración | BookVerse</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/styles.css?v=<?= filemtime(__DIR__ . '/../css/styles.css') ?>">
    <link rel="stylesheet" href="../css/base/dark.css?v=<?= filemtime(__DIR__ . '/../css/base/dark.css') ?>">
    <script src="../assets/js/theme.js?v=<?= filemtime(__DIR__ . '/../assets/js/theme.js') ?>"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script defer src="../assets/js/form-validations.js"></script>
</head>
<body class="panel-page admin-page">
    <?php include '../includes/navbar.php'; ?>

    <section class="shell">
        <main class="panel">
            <?php
            $banner = [
                'id'     => 'moderation-title',
                'rotulo' => 'Revisión de contenido',
                'titulo' => 'Panel de moderación',
                'texto'  => 'Revisa las propuestas nuevas y mantén al día el catálogo.',
                'datos'  => [
                    [3, 'pendientes'],
                    [count($librosPublicados), 'publicados'],
                ],
            ];
            include '../includes/banner.php';
            ?>

            <div class="panel-body">
                <aside class="sidebar">
                    <h2>Administración</h2>
                    <p class="sidebar-text">Gestiona las propuestas de la comunidad.</p>
                    <nav aria-label="Secciones de administración">
                        <a class="is-selected" href="#pending">
                            <span>Por revisar</span>
                            <b>3</b>
                        </a>
                        <a href="#published">
                            <span>Libros publicados</span>
                            <b><?= count($librosPublicados) ?></b>
                        </a>
                    </nav>
                </aside>

                <div class="panel-main">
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
                    <section id="pending" aria-labelledby="pending-title">
                        <div class="moderation-list-header d-flex align-items-start align-items-sm-center justify-content-between gap-3 mb-3">
                            <div>
                                <h2 class="section-title" id="pending-title">Propuestas pendientes</h2>
                                <p>Comprueba los datos antes de aprobar, editar o rechazar cada libro.</p>
                            </div>
                            <span class="tag tag-warning">Pendiente de revisión</span>
                        </div>

                        <article class="box moderation-card">
                            <img class="cover-thumbnail" src="../assets/img/bv_1_libro_cerra.svg" alt="" width="40" height="54">
                            <div class="moderation-info">
                                <div class="title-and-status d-flex flex-wrap align-items-center gap-2">
                                    <h3>Neuromante</h3>
                                    <span class="tag tag-warning">Pendiente</span>
                                </div>
                                <p class="moderation-author">William Gibson</p>
                                <p class="moderation-detail"><strong>ISBN</strong> 978-8445074091</p>
                                <p class="moderation-origin">Propuesto por <strong>Lector de prueba</strong><span aria-hidden="true">·</span>15 nov. 2026</p>
                            </div>
                            <div class="moderation-actions d-flex flex-shrink-0 flex-wrap justify-content-start justify-content-sm-end gap-2" aria-label="Acciones para Neuromante">
                                <button class="btn btn-sm btn-ok" type="button">Aprobar</button>
                                <button class="btn btn-sm btn-line" type="button">Editar</button>
                                <button class="btn btn-sm btn-danger-solid" type="button">Rechazar</button>
                            </div>
                        </article>

                        <article class="box moderation-card">
                            <img class="cover-thumbnail" src="../assets/img/bv_1_libro_cerra.svg" alt="" width="40" height="54">
                            <div class="moderation-info">
                                <div class="title-and-status d-flex flex-wrap align-items-center gap-2">
                                    <h3>Fahrenheit 451</h3>
                                    <span class="tag tag-warning">Pendiente</span>
                                </div>
                                <p class="moderation-author">Ray Bradbury</p>
                                <p class="moderation-detail"><strong>ISBN</strong> 978-8445077634</p>
                                <p class="moderation-origin">Propuesto por <strong>Clara Vidal</strong><span aria-hidden="true">·</span>16 nov. 2026</p>
                            </div>
                            <div class="moderation-actions d-flex flex-shrink-0 flex-wrap justify-content-start justify-content-sm-end gap-2" aria-label="Acciones para Fahrenheit 451">
                                <button class="btn btn-sm btn-ok" type="button">Aprobar</button>
                                <button class="btn btn-sm btn-line" type="button">Editar</button>
                                <button class="btn btn-sm btn-danger-solid" type="button">Rechazar</button>
                            </div>
                        </article>

                        <article class="box moderation-card">
                            <img class="cover-thumbnail" src="../assets/img/bv_1_libro_cerra.svg" alt="" width="40" height="54">
                            <div class="moderation-info">
                                <div class="title-and-status d-flex flex-wrap align-items-center gap-2">
                                    <h3>El problema de los tres cuerpos</h3>
                                    <span class="tag tag-warning">Pendiente</span>
                                </div>
                                <p class="moderation-author">Cixin Liu</p>
                                <p class="moderation-detail"><strong>ISBN</strong> 978-8466659734</p>
                                <p class="moderation-origin">Propuesto por <strong>Marcos Ruiz</strong><span aria-hidden="true">·</span>17 nov. 2026</p>
                            </div>
                            <div class="moderation-actions d-flex flex-shrink-0 flex-wrap justify-content-start justify-content-sm-end gap-2" aria-label="Acciones para El problema de los tres cuerpos">
                                <button class="btn btn-sm btn-ok" type="button">Aprobar</button>
                                <button class="btn btn-sm btn-line" type="button">Editar</button>
                                <button class="btn btn-sm btn-danger-solid" type="button">Rechazar</button>
                            </div>
                        </article>
                    </section>

                    <section class="mt-5" id="published" aria-labelledby="published-title">
                        <div class="moderation-list-header d-flex align-items-start align-items-sm-center justify-content-between gap-3 mb-3">
                            <div>
                                <h2 class="section-title" id="published-title">Libros publicados</h2>
                                <p>Elimina un libro si ya no debe estar en el catálogo.</p>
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
                                    <img class="cover-thumbnail" src="../assets/img/bv_1_libro_cerra.svg" alt="" width="40" height="54">
                                    <div class="moderation-info">
                                        <div class="title-and-status d-flex flex-wrap align-items-center gap-2">
                                            <h3><?= htmlspecialchars($libro['titulo'], ENT_QUOTES, 'UTF-8') ?></h3>
                                            <span class="tag tag-success">Publicado</span>
                                        </div>
                                        <p class="moderation-author"><?= htmlspecialchars($libro['autor'], ENT_QUOTES, 'UTF-8') ?></p>
                                        <p class="moderation-detail"><strong>ISBN</strong> <?= htmlspecialchars($libro['isbn'], ENT_QUOTES, 'UTF-8') ?></p>
                                    </div>
                                    <div class="moderation-actions d-flex flex-shrink-0 flex-wrap justify-content-start justify-content-sm-end gap-2" aria-label="Acciones para <?= htmlspecialchars($libro['titulo'], ENT_QUOTES, 'UTF-8') ?>">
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
    <?php include '../includes/footer.php'; ?>
</body>
</html>
