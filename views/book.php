<?php
// BookVerse — Detalle del libro (solo libros publicados) y gestión de reseñas

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/libros.php';
require_once __DIR__ . '/../includes/resenas.php';
require_once __DIR__ . '/../includes/lista.php';

$usuarioActual = obtenerUsuarioAutenticado();
$usuarioId = $usuarioActual ? (int)$usuarioActual['id'] : null;

$libroId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$libroId && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $libroId = filter_input(INPUT_POST, 'libro_id', FILTER_VALIDATE_INT);
}

$mensajeExito = '';
$mensajeInfo = '';
$mensajeError = '';

// Procesar acciones POST (reseñas y lista de lectura)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = filter_input(INPUT_POST, 'accion', FILTER_DEFAULT);

    if ($accion === 'anadir_lista') {
        if (!$usuarioId) {
            $destino = obtenerBaseUrl() . '/views/book.php' . ($libroId ? '?id=' . $libroId : '');
            header('Location: ' . obtenerBaseUrl() . '/auth/login.php?redirect=' . urlencode($destino));
            exit;
        }

        $estadoElegido = trim((string)(filter_input(INPUT_POST, 'estado') ?? 'quiero_leer'));
        if (!$libroId || obtenerLibroPublicadoPorId($pdo, (int)$libroId) === null) {
            $mensajeError = "No se puede añadir un libro que no está publicado.";
        } else {
            $resLista = anadirLibroLista($pdo, $usuarioId, (int)$libroId, $estadoElegido);
            if ($resLista['exito']) {
                header("Location: book.php?id={$libroId}&lista=anadido");
                exit;
            }
            $mensajeInfo = $resLista['mensaje'];
        }
    } elseif ($accion === 'guardar_resena') {
        if (!$usuarioId) {
            $destino = obtenerBaseUrl() . '/views/book.php' . ($libroId ? '?id=' . $libroId : '');
            header('Location: ' . obtenerBaseUrl() . '/auth/login.php?redirect=' . urlencode($destino));
            exit;
        }

        $valoracionForm = filter_input(INPUT_POST, 'valoracion', FILTER_VALIDATE_INT);
        $textoForm = (string)(filter_input(INPUT_POST, 'texto') ?? '');

        if (!$libroId) {
            $mensajeError = "ID de libro no válido.";
        } else {
            $res = guardarOActualizarResena($pdo, $libroId, $usuarioId, (int)$valoracionForm, (string)$textoForm);
            if ($res['exito']) {
                header("Location: book.php?id={$libroId}&guardado=1");
                exit;
            }
            $mensajeError = $res['mensaje'];
        }
    } elseif ($accion === 'eliminar_resena') {
        if (!$usuarioId) {
            header('Location: ' . obtenerBaseUrl() . '/auth/login.php');
            exit;
        }

        $resenaId = filter_input(INPUT_POST, 'resena_id', FILTER_VALIDATE_INT);
        if ($resenaId && $libroId) {
            $res = eliminarResenaPropia($pdo, $resenaId, $usuarioId);
            if ($res['exito']) {
                header("Location: book.php?id={$libroId}&eliminado=1");
                exit;
            }
            $mensajeError = $res['mensaje'];
        }
    }
}

if (isset($_GET['guardado'])) {
    $mensajeExito = "¡Tu reseña ha sido procesada con éxito!";
} elseif (isset($_GET['eliminado'])) {
    $mensajeExito = "Tu reseña ha sido eliminada.";
} elseif (isset($_GET['lista']) && $_GET['lista'] === 'anadido') {
    $mensajeExito = "Libro añadido correctamente a tu lista de lecturas.";
}

// Cargar el libro únicamente si está publicado
$libro = $libroId ? obtenerLibroPublicadoPorId($pdo, $libroId) : null;

$resenas = [];
$valoracion = ['total' => 0, 'media' => null];
$miResena = null;

if ($libro !== null) {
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
    <title><?= $libro ? htmlspecialchars($libro['titulo'], ENT_QUOTES, 'UTF-8') . ' | BookVerse' : 'Libro no disponible | BookVerse' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/base.css">
    <script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script defer src="../form-validations.js"></script>
</head>
<body class="pagina-catalogo pagina-detalle">
    <?php include '../includes/navbar.php'; ?>

    <section class="marco-catalogo">
        <main class="panel-catalogo panel-detalle">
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

            <?php if ($libro === null): ?>
                <div class="p-4">
                    <div class="alert alert-warning" role="alert">
                        Este libro no existe o aún está pendiente de verificación.
                    </div>
                    <a class="btn btn-outline-secondary" href="catalog.php">Volver al catálogo</a>
                </div>
            <?php else: ?>
                <div class="contenedor-fichas-libro">
                    <article class="ficha-libro">
                        <div class="cuerpo-detalle">
                            <div class="contenido-principal-detalle">
                                <nav class="migas-de-pan" aria-label="Ruta de navegación">
                                    <a href="catalog.php">Catálogo</a><span></span>
                                    <a href="catalog.php?genero=<?= (int)$libro['genero_id'] ?>"><?= htmlspecialchars($libro['genero_nombre'], ENT_QUOTES, 'UTF-8') ?></a><span></span>
                                    <b><?= htmlspecialchars($libro['titulo'], ENT_QUOTES, 'UTF-8') ?></b>
                                </nav>
                                <div class="resumen-libro">
                                    <div class="portada-detalle">
                                        <img class="portada-ilustrada" src="../assets/img/bv_1_libro_cerrado.svg" alt="Portada de <?= htmlspecialchars($libro['titulo'], ENT_QUOTES, 'UTF-8') ?>">
                                    </div>
                                    <div class="informacion-resumen">
                                        <p class="etiqueta-genero"><?= htmlspecialchars($libro['genero_nombre'], ENT_QUOTES, 'UTF-8') ?></p>
                                        <h1><?= htmlspecialchars($libro['titulo'], ENT_QUOTES, 'UTF-8') ?></h1>
                                        <small><?= htmlspecialchars($libro['autor'], ENT_QUOTES, 'UTF-8') ?></small>
                                        <div class="estrellas-detalle" aria-label="Valoración: <?= htmlspecialchars(renderizarTextoMedia($valoracion['media'], $valoracion['total']), ENT_QUOTES, 'UTF-8') ?>">
                                            <b><?= renderizarEstrellasVisuales($valoracion['media']) ?></b>
                                        </div>
                                        <p class="dato-valoraciones">
                                            <?= htmlspecialchars(renderizarTextoMedia($valoracion['media'], $valoracion['total']), ENT_QUOTES, 'UTF-8') ?>
                                        </p>
                                        <?php if ($usuarioId && !esAdmin()): ?>
                                            <form method="post" action="book.php?id=<?= (int)$libro['id'] ?>" class="d-flex flex-wrap gap-2 align-items-center mb-2">
                                                <input type="hidden" name="accion" value="anadir_lista">
                                                <input type="hidden" name="libro_id" value="<?= (int)$libro['id'] ?>">
                                                <label class="visually-hidden" for="estado-lista">Estado de lectura</label>
                                                <select name="estado" id="estado-lista" class="form-select form-select-sm w-auto">
                                                    <option value="quiero_leer">Por leer</option>
                                                    <option value="leyendo">Leyendo ahora</option>
                                                    <option value="leido">Leído</option>
                                                </select>
                                                <button class="boton-agregar-lista" type="submit">Añadir a mi lista</button>
                                            </form>
                                        <?php elseif (!$usuarioId): ?>
                                            <a href="<?= htmlspecialchars(obtenerBaseUrl(), ENT_QUOTES, 'UTF-8') ?>/auth/login.php?redirect=<?= urlencode(obtenerBaseUrl() . '/views/book.php?id=' . (int)$libro['id']) ?>" class="boton-agregar-lista text-decoration-none d-inline-flex align-items-center justify-content-center mb-2">
                                                Añadir a mi lista
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($usuarioId): ?>
                                            <button class="boton-agregar-estanteria" type="button" data-bs-toggle="modal" data-bs-target="#modalResena">
                                                <?= $miResena ? 'Editar mi reseña' : 'Añadir reseña' ?>
                                            </button>
                                        <?php else: ?>
                                            <a href="<?= htmlspecialchars(obtenerBaseUrl(), ENT_QUOTES, 'UTF-8') ?>/auth/login.php?redirect=<?= urlencode(obtenerBaseUrl() . '/views/book.php?id=' . (int)$libro['id']) ?>" class="boton-agregar-estanteria text-decoration-none d-inline-flex align-items-center justify-content-center">
                                                Añadir reseña
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <section class="sinopsis">
                                    <h2>Descripción</h2>
                                    <p><?= nl2br(htmlspecialchars($libro['descripcion'], ENT_QUOTES, 'UTF-8')) ?></p>
                                </section>
                            </div>
                            <aside class="barra-lateral-detalle">
                                <h2>Detalles del libro</h2>
                                <dl>
                                    <dt>ISBN</dt><dd><?= htmlspecialchars($libro['isbn'], ENT_QUOTES, 'UTF-8') ?></dd>
                                    <dt>Género</dt><dd><?= htmlspecialchars($libro['genero_nombre'], ENT_QUOTES, 'UTF-8') ?></dd>
                                    <dt>Fecha de alta</dt><dd><?= htmlspecialchars($libro['fecha_envio'], ENT_QUOTES, 'UTF-8') ?></dd>
                                </dl>
                                <div class="seccion-valoracion">
                                    <h2>Valoraciones</h2>
                                    <div class="valoracion-media">
                                        <strong><?= $valoracion['media'] !== null ? number_format($valoracion['media'], 1, ',', '.') : '—' ?></strong>
                                        <span><?= renderizarEstrellasVisuales($valoracion['media']) ?></span>
                                    </div>
                                    <p class="aviso-valoraciones"><?= (int)$valoracion['total'] ?> reseñas registradas.</p>
                                </div>
                                <section class="resenas">
                                    <div class="encabezado-resenas">
                                        <h2>Reseñas de la comunidad</h2>
                                        <a href="catalog.php">Volver</a>
                                    </div>
                                    <?php if (empty($resenas)): ?>
                                        <p class="text-muted small">Sé el primero en compartir tu opinión sobre este libro.</p>
                                    <?php else: ?>
                                        <?php foreach ($resenas as $r): ?>
                                            <article>
                                                <div class="imagen-perfil" aria-hidden="true"></div>
                                                <div>
                                                    <strong><?= $r['usuario_nombre'] ?></strong>
                                                    <div><span><?= renderizarEstrellasVisuales((float)$r['valoracion']) ?></span></div>
                                                    <p><?= $r['texto_formateado'] ?></p>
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

                        <?php if ($usuarioId): ?>
                            <div class="modal fade" id="modalResena" tabindex="-1" aria-labelledby="labelModalResena" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="labelModalResena"><?= $miResena ? 'Editar mi reseña' : 'Añadir reseña' ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                        </div>
                                        <form method="POST" action="book.php?id=<?= (int)$libro['id'] ?>">
                                            <input type="hidden" name="accion" value="guardar_resena">
                                            <input type="hidden" name="libro_id" value="<?= (int)$libro['id'] ?>">
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label for="val-resena" class="form-label font-monospace">Puntuación (de 1 a 5 estrellas):</label>
                                                    <select name="valoracion" id="val-resena" class="form-select" required>
                                                        <?php $miVal = $miResena['valoracion'] ?? 5; ?>
                                                        <option value="5" <?= $miVal == 5 ? 'selected' : '' ?>>★★★★★ (5 estrellas - Obra maestra)</option>
                                                        <option value="4" <?= $miVal == 4 ? 'selected' : '' ?>>★★★★☆ (4 estrellas - Muy bueno)</option>
                                                        <option value="3" <?= $miVal == 3 ? 'selected' : '' ?>>★★★☆☆ (3 estrellas - Bueno)</option>
                                                        <option value="2" <?= $miVal == 2 ? 'selected' : '' ?>>★★☆☆☆ (2 estrellas - Regular)</option>
                                                        <option value="1" <?= $miVal == 1 ? 'selected' : '' ?>>★☆☆☆☆ (1 estrella - No me gustó)</option>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label for="txt-resena" class="form-label">Tu opinión sobre el libro:</label>
                                                    <textarea name="texto" id="txt-resena" class="form-control" rows="4" placeholder="Escribe al menos 5 caracteres sobre lo que te ha parecido..." minlength="5" required><?= htmlspecialchars($miResena['texto'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                <button type="submit" class="btn btn-warning"><?= $miResena ? 'Actualizar reseña' : 'Publicar reseña' ?></button>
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
</body>
</html>
