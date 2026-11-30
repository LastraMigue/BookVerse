<?php
// BookVerse — Panel de administración (solo administrador)

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/libros.php';

// Exigir privilegios de administrador para acceder a la vista
exigirAdmin();

$mensajeExito = '';
$mensajeError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Re-verificar rol administrador en el servidor para cada acción POST
    exigirAdmin();

    $accion = (string)(filter_input(INPUT_POST, 'accion') ?? '');
    if ($accion === 'eliminar_libro') {
        $libroId = filter_input(INPUT_POST, 'libro_id', FILTER_VALIDATE_INT);
        if (!$libroId || $libroId <= 0) {
            $mensajeError = "ID de libro no válido.";
        } else {
            $res = eliminarLibroCompleto($pdo, (int)$libroId);
            if ($res['exito']) {
                header('Location: administration.php?mensaje=libro_eliminado#publicados');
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
    <link rel="stylesheet" href="../css/base.css">
    <script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script defer src="../form-validations.js"></script>
</head>
<body class="pagina-catalogo pagina-administracion">
    <?php include '../includes/navbar.php'; ?>

    <section class="marco-catalogo marco-administracion">
        <main class="panel-catalogo panel-administracion">
            <header class="navegacion-catalogo">
                <p class="etiqueta-panel-admin">Panel de administración</p>
            </header>

            <div class="cuerpo-administracion">
                <aside class="barra-lateral-biblioteca barra-lateral-administracion">
                    <p class="rotulo-biblioteca">BookVerse</p>
                    <h2>Administración</h2>
                    <p class="descripcion-biblioteca">Gestiona las propuestas de la comunidad.</p>
                    <nav aria-label="Secciones de administración">
                        <a class="seleccionado" href="#pendientes">
                            <span class="simbolo-menu" aria-hidden="true"></span>
                            <span>Por revisar</span>
                            <b>3</b>
                        </a>
                        <a href="#publicados">
                            <span class="simbolo-menu-cuadrado" aria-hidden="true"></span>
                            <span>Libros publicados</span>
                            <b><?= count($librosPublicados) ?></b>
                        </a>
                    </nav>
                </aside>

                <div class="contenido-moderacion">
                    <header class="encabezado-moderacion">
                        <div>
                            <p class="rotulo-listas">Revisión de contenido</p>
                            <h1>Panel de moderación</h1>
                            <p class="descripcion-moderacion">Revisa las propuestas nuevas y mantén al día el catálogo.</p>
                        </div>
                        <div class="cuenta-pendientes" aria-label="3 propuestas pendientes">
                            <strong>3</strong>
                            <span>pendientes</span>
                        </div>
                    </header>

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

                    <nav class="pestanas-reportes" aria-label="Listas de moderación">
                        <a class="activo" href="#pendientes">Pendientes <span>3</span></a>
                        <a href="#publicados">Publicados <span><?= count($librosPublicados) ?></span></a>
                    </nav>

                    <section class="lista-moderacion" id="pendientes" aria-labelledby="titulo-pendientes">
                        <div class="encabezado-lista-moderacion">
                            <div>
                                <h2 id="titulo-pendientes">Propuestas pendientes</h2>
                                <p>Comprueba los datos antes de aprobar o rechazar cada libro.</p>
                            </div>
                            <span class="estado-moderacion estado-pendiente">Pendiente de revisión</span>
                        </div>

                        <article class="tarjeta-moderacion">
                            <div class="datos-moderacion">
                                <div class="titulo-y-estado">
                                    <h3>Neuromante</h3>
                                    <span class="estado-moderacion estado-pendiente">Pendiente</span>
                                </div>
                                <p class="autor-moderacion">William Gibson</p>
                                <p class="detalle-moderacion"><strong>ISBN</strong> 978-8445074091</p>
                                <p class="descripcion-libro-moderacion">Case era el mejor vaquero del ciberespacio hasta que cometió un error fatal; ahora le ofrecen una última oportunidad de redención.</p>
                                <p class="origen-moderacion">Propuesto por <strong>Lector de prueba</strong><span aria-hidden="true">·</span>15 nov. 2026</p>
                            </div>
                            <div class="acciones-moderacion" aria-label="Acciones para Neuromante">
                                <button class="boton-moderacion boton-aprobar" type="button">Aprobar</button>
                                <button class="boton-moderacion boton-rechazar" type="button">Rechazar</button>
                            </div>
                        </article>

                        <article class="tarjeta-moderacion">
                            <div class="datos-moderacion">
                                <div class="titulo-y-estado">
                                    <h3>Fahrenheit 451</h3>
                                    <span class="estado-moderacion estado-pendiente">Pendiente</span>
                                </div>
                                <p class="autor-moderacion">Ray Bradbury</p>
                                <p class="detalle-moderacion"><strong>ISBN</strong> 978-8445077634</p>
                                <p class="descripcion-libro-moderacion">En un futuro distópico, los bomberos queman libros en lugar de apagar incendios. Una novela fundamental sobre la censura y el conocimiento.</p>
                                <p class="origen-moderacion">Propuesto por <strong>Clara Vidal</strong><span aria-hidden="true">·</span>16 nov. 2026</p>
                            </div>
                            <div class="acciones-moderacion" aria-label="Acciones para Fahrenheit 451">
                                <button class="boton-moderacion boton-aprobar" type="button">Aprobar</button>
                                <button class="boton-moderacion boton-rechazar" type="button">Rechazar</button>
                            </div>
                        </article>

                        <article class="tarjeta-moderacion">
                            <div class="datos-moderacion">
                                <div class="titulo-y-estado">
                                    <h3>El problema de los tres cuerpos</h3>
                                    <span class="estado-moderacion estado-pendiente">Pendiente</span>
                                </div>
                                <p class="autor-moderacion">Cixin Liu</p>
                                <p class="detalle-moderacion"><strong>ISBN</strong> 978-8466659734</p>
                                <p class="descripcion-libro-moderacion">Un proyecto militar secreto en China contacta con una civilización extraterrestre al borde del colapso planetario.</p>
                                <p class="origen-moderacion">Propuesto por <strong>Marcos Ruiz</strong><span aria-hidden="true">·</span>17 nov. 2026</p>
                            </div>
                            <div class="acciones-moderacion" aria-label="Acciones para El problema de los tres cuerpos">
                                <button class="boton-moderacion boton-aprobar" type="button">Aprobar</button>
                                <button class="boton-moderacion boton-rechazar" type="button">Rechazar</button>
                            </div>
                        </article>
                    </section>

                    <section class="lista-moderacion lista-publicados" id="publicados" aria-labelledby="titulo-publicados">
                        <div class="encabezado-lista-moderacion">
                            <div>
                                <h2 id="titulo-publicados">Libros publicados</h2>
                                <p>Corrige los datos del catálogo o elimina un libro si es necesario.</p>
                            </div>
                            <span class="estado-moderacion estado-publicado">En catálogo</span>
                        </div>

                        <?php if (empty($librosPublicados)): ?>
                            <div class="alert alert-info" role="alert">
                                No hay libros publicados en el catálogo.
                            </div>
                        <?php else: ?>
                            <?php foreach ($librosPublicados as $libro): ?>
                                <article class="tarjeta-moderacion tarjeta-publicada">
                                    <div class="datos-moderacion">
                                        <div class="titulo-y-estado">
                                            <h3><?= htmlspecialchars($libro['titulo'], ENT_QUOTES, 'UTF-8') ?></h3>
                                            <span class="estado-moderacion estado-publicado">Publicado</span>
                                        </div>
                                        <p class="autor-moderacion"><?= htmlspecialchars($libro['autor'], ENT_QUOTES, 'UTF-8') ?></p>
                                        <p class="detalle-moderacion"><strong>ISBN</strong> <?= htmlspecialchars($libro['isbn'], ENT_QUOTES, 'UTF-8') ?></p>
                                    </div>
                                    <div class="acciones-moderacion" aria-label="Acciones para <?= htmlspecialchars($libro['titulo'], ENT_QUOTES, 'UTF-8') ?>">
                                        <a class="boton-moderacion boton-editar text-decoration-none d-inline-flex align-items-center justify-content-center" href="book-form.php?edit_id=<?= (int)$libro['id'] ?>">Editar</a>
                                        <form method="post" action="administration.php" data-confirm="¿Seguro que deseas eliminar este libro? También se borrarán sus reseñas y sus entradas en listas de lectura." class="d-inline">
                                            <input type="hidden" name="accion" value="eliminar_libro">
                                            <input type="hidden" name="libro_id" value="<?= (int)$libro['id'] ?>">
                                            <button class="boton-moderacion boton-eliminar" type="submit">Eliminar</button>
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
</body>
</html>
