<?php
// Sesión, conexión y funciones de libros
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/libros.php';

// ¿Viene un edit_id? Entonces es el administrador editando
$hayEditParam = isset($_GET['edit_id']) || isset($_POST['edit_id']);
// Id del libro a editar: por la URL o por POST
$editId = filter_input(INPUT_GET, 'edit_id', FILTER_VALIDATE_INT);
if (!$editId && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $editId = filter_input(INPUT_POST, 'edit_id', FILTER_VALIDATE_INT);
}

if ($hayEditParam) {
    // Solo el administrador puede editar libros publicados
    exigirAdmin();
} else {
    // Proponer exige sesión de lector; al administrador se le manda a moderación.
    exigirSesion(obtenerBaseUrl() . '/views/book-form.php');
}

// Géneros para el desplegable
$generos = obtenerGeneros($pdo);
// Errores y valores del formulario (vacíos al proponer)
$errores = [];
$titulo = '';
$autor = '';
$isbn = '';
$generoId = '';
$descripcion = '';

if ($hayEditParam) {
    // Id no válido: de vuelta al panel con un aviso
    if (!$editId || $editId <= 0) {
        header('Location: administration.php?error=libro_no_encontrado#published');
        exit;
    }

    // Carga el libro; si no existe o está rechazado, de vuelta al panel
    $libroEditar = obtenerLibroEditable($pdo, (int)$editId);
    if ($libroEditar === null) {
        header('Location: administration.php?error=libro_no_encontrado#published');
        exit;
    }

    // Al guardar se vuelve a la sección del panel de la que se vino
    $seccionVuelta = $libroEditar['estado'] === 'pendiente' ? 'pending' : 'published';

    // Rellena el formulario con los datos actuales
    $titulo = $libroEditar['titulo'];
    $autor = $libroEditar['autor'];
    $isbn = $libroEditar['isbn'];
    $generoId = (string)$libroEditar['genero_id'];
    $descripcion = $libroEditar['descripcion'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Lee los campos enviados
    $titulo = trim((string)(filter_input(INPUT_POST, 'titulo') ?? ''));
    $autor = trim((string)(filter_input(INPUT_POST, 'autor') ?? ''));
    $isbn = trim((string)(filter_input(INPUT_POST, 'isbn') ?? ''));
    $generoId = (string)(filter_input(INPUT_POST, 'genero_id') ?? '');
    $descripcion = trim((string)(filter_input(INPUT_POST, 'descripcion') ?? ''));

    // Datos agrupados para proponerLibro o actualizarLibro
    $datosFormulario = [
        'titulo'      => $titulo,
        'autor'       => $autor,
        'isbn'        => $isbn,
        'genero_id'   => $generoId,
        'descripcion' => $descripcion
    ];

    // La portada se comprueba antes de guardar el libro, para no dejar un libro a medias si la imagen no vale.
    $portada = validarPortadaSubida($_FILES['portada'] ?? null);

    if ($portada['error'] !== null) {
        // Se muestran también los fallos del resto de campos, para corregirlo todo de una vez
        $validacion = validarDatosLibro($pdo, $titulo, $autor, $isbn, $generoId, $descripcion, $hayEditParam ? (int)$editId : null);
        $errores = array_merge($validacion['errores'], [$portada['error']]);
    } elseif ($hayEditParam) {
        // Editar: guarda los cambios y, si hay portada nueva, la sustituye
        $resultado = actualizarLibro($pdo, (int)$editId, $datosFormulario);
        if ($resultado['exito']) {
            if ($portada['hay']) {
                guardarPortadaLibro($_FILES['portada'], (int)$editId, $portada['extension']);
            }
            header('Location: administration.php?mensaje=libro_actualizado#' . $seccionVuelta);
            exit;
        }
        $errores = $resultado['errores'];
    } else {
        // Proponer: crea el libro como pendiente y guarda su portada con el id nuevo
        $usuario = obtenerUsuarioAutenticado();
        $resultado = proponerLibro($pdo, $datosFormulario, (int)$usuario['id']);
        if ($resultado['exito']) {
            if ($portada['hay']) {
                guardarPortadaLibro($_FILES['portada'], $resultado['libro_id'], $portada['extension']);
            }
            header('Location: catalog.php?mensaje=libro_pendiente');
            exit;
        }
        $errores = $resultado['errores'];
    }
}

// Título de la pestaña y del banner
$tituloPagina = $hayEditParam ? 'Editar libro' : 'Propón un libro';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Propón o edita libros en BookVerse.">
    <title><?= htmlspecialchars($tituloPagina, ENT_QUOTES, 'UTF-8') ?> | BookVerse</title>
    <?php // Bootstrap, sus iconos y nuestros estilos ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/styles.css?v=<?= filemtime(__DIR__ . '/../assets/css/styles.css') ?>">
    <link rel="stylesheet" href="../assets/css/base/dark.css?v=<?= filemtime(__DIR__ . '/../assets/css/base/dark.css') ?>">
    <?php // El tema va primero, sin defer, para que no parpadee ?>
    <script src="../assets/js/theme.js?v=<?= filemtime(__DIR__ . '/../assets/js/theme.js') ?>"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php // Validación del formulario (módulo JS) ?>
    <script type="module" src="../assets/js/form-validations.js?v=<?= filemtime(__DIR__ . '/../assets/js/form-validations.js') ?>"></script>
</head>
<body class="panel-page form-page">
    <?php // Cabecera común ?>
    <?php include '../includes/navbar.php'; ?>

    <section class="shell">
        <main class="panel">
            <?php
            // Datos del banner: el texto cambia si se edita o se propone
            $banner = [
                'id'     => 'form-title',
                'rotulo' => $hayEditParam ? 'Panel de administración' : 'Un moderador revisa cada propuesta',
                'titulo' => $tituloPagina,
                'texto'  => $hayEditParam ? ($libroEditar['estado'] === 'pendiente' ? 'Corrige los datos de la propuesta antes de aprobarla.' : 'Modifica los datos del libro publicado en el catálogo.') : 'Comparte los datos del libro que te gustaría ver en BookVerse.',
            ];
            // Pinta el banner
            include '../includes/banner.php';
            ?>

            <div class="panel-main">
                <?php // Lista de errores, si los hay ?>
                <?php if (!empty($errores)): ?>
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">
                            <?php foreach ($errores as $error): ?>
                                <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php // enctype multipart: hace falta para poder enviar la imagen ?>
                <form class="book-form row g-4" id="proposal-form" action="book-form.php<?= $hayEditParam ? '?edit_id=' . (int)$editId : '' ?>" method="post" enctype="multipart/form-data" novalidate>
                    <?php // Al editar, el id viaja oculto en el formulario ?>
                    <?php if ($hayEditParam): ?>
                        <input type="hidden" name="edit_id" value="<?= (int)$editId ?>">
                    <?php endif; ?>

                    <div class="form-fields col-12 col-lg-7">
                        <h2>Datos del libro</h2>
                        <?php // Cada campo con su límite de caracteres, igual que en el servidor ?>
                        <label class="form-label" for="title">Título</label>
                        <input class="form-control" id="title" name="titulo" type="text" autocomplete="off" maxlength="100" placeholder="Ej.: El nombre del viento" value="<?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?>" required>

                        <label class="form-label" for="author">Autor o autora</label>
                        <input class="form-control" id="author" name="autor" type="text" autocomplete="off" maxlength="60" placeholder="Ej.: Patrick Rothfuss" value="<?= htmlspecialchars($autor, ENT_QUOTES, 'UTF-8') ?>" required>

                        <div class="field-row row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="genre">Género</label>
                                <select class="form-select" id="genre" name="genero_id" required>
                                    <option value="" disabled <?= $generoId === '' ? 'selected' : '' ?>>Elige un género</option>
                                    <?php // Un option por género; queda marcado el elegido ?>
                                    <?php foreach ($generos as $genero): ?>
                                        <option value="<?= (int)$genero['id'] ?>" <?= (string)$genero['id'] === (string)$generoId ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($genero['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="isbn">ISBN</label>
                                <input class="form-control" id="isbn" name="isbn" type="text" autocomplete="off" maxlength="20" placeholder="Ej.: 978-8401352836" value="<?= htmlspecialchars($isbn, ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                        </div>

                        <label class="form-label" for="description">Descripción</label>
                        <textarea class="form-control" id="description" name="descripcion" rows="5" maxlength="1500" placeholder="Cuéntales a otros lectores de qué trata..." required><?= htmlspecialchars($descripcion, ENT_QUOTES, 'UTF-8') ?></textarea>
                        <small class="char-counter">Hasta 1.500 caracteres. Evita incluir el final de la historia.</small>
                    </div>
                    <div class="cover-column col-12 col-lg-5">
                        <h2>Portada <span>(opcional)</span></h2>
                        <?php // Portada actual (solo al editar) ?>
                        <?php $portadaActual = $hayEditParam ? obtenerPortadaLibro($titulo, (int)$editId) : null; ?>
                        <div class="cover-upload">
                            <?php if ($portadaActual !== null): ?>
                                <img class="cover-current" src="../assets/img/<?= htmlspecialchars($portadaActual, ENT_QUOTES, 'UTF-8') ?>" alt="Portada actual de <?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?>" width="96" height="144">
                                <strong>Portada actual</strong>
                            <?php else: ?>
                                <span class="upload-icon" aria-hidden="true">↑</span>
                                <strong>Añade una imagen de portada</strong>
                            <?php endif; ?>
                            <small id="cover-help">JPG, PNG o WebP, de hasta 2 MB.</small>
                            <?php // El input de archivo va oculto; la etiqueta hace de botón ?>
                            <input class="cover-input visually-hidden" id="cover" name="portada" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="cover-help">
                            <label class="btn btn-line btn-sm" for="cover"><?= $portadaActual !== null ? 'Cambiar imagen' : 'Seleccionar imagen' ?></label>
                            <?php // Aquí escribe el JS el nombre del archivo elegido ?>
                            <span class="cover-file-name" id="cover-file-name" aria-live="polite"></span>
                            <em><?= $hayEditParam ? 'Si no eliges ninguna, el libro mantiene su portada.' : 'No es necesario adjuntar una portada para guardar el libro.' ?></em>
                        </div>
                        <div class="box box-soft">
                            <strong>Un buen consejo</strong>
                            <p>Comprueba el título, el autor y el ISBN antes de guardar.</p>
                        </div>
                    </div>
                </form>
                <?php // El botón está fuera del form; form="proposal-form" lo une a él ?>
                <div class="form-actions d-flex justify-content-end mt-4 pt-3">
                    <button class="btn btn-gold" type="submit" form="proposal-form">
                        <?= $hayEditParam ? 'Guardar cambios' : 'Enviar propuesta' ?>
                    </button>
                </div>
            </div>
        </main>
    </section>
    <?php // Pie de página común ?>
    <?php include '../includes/footer.php'; ?>
</body>
</html>
