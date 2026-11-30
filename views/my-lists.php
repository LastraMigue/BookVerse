<?php
// BookVerse — Mis listas de lectura (requiere sesión)

// Incluir autenticación, listas y libros
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/lista.php';
require_once __DIR__ . '/../includes/libros.php';

exigirSesion(obtenerBaseUrl() . '/views/my-lists.php');

// Verificar que el usuario esté autenticado
$usuarioActual = obtenerUsuarioAutenticado();
$usuarioId = (int)$usuarioActual['id'];

$mensajeExito = '';
$mensajeError = '';

// Recoger los filtros enviados mediante GET (Búsqueda;título, género y autor)
$busqueda = trim($_GET['q'] ?? '');
$autorFiltro = trim($_GET['autor'] ?? '');

$generoIdFiltro = filter_input(INPUT_GET, 'genero', FILTER_VALIDATE_INT);

if ($generoIdFiltro === false || $generoIdFiltro <= 0) {
    $generoIdFiltro = null;
}

// Obtener los géneros disponibles para el formulario
$generos = obtenerGeneros($pdo);



if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Asegurar sesión activa y operar siempre sobre la lista del usuario autenticado
    exigirSesion(obtenerBaseUrl() . '/views/my-lists.php');

    $accion = (string)(filter_input(INPUT_POST, 'accion') ?? '');
    $libroId = filter_input(INPUT_POST, 'libro_id', FILTER_VALIDATE_INT);

    if (!$libroId || $libroId <= 0) {
        $mensajeError = "Libro no válido.";
    } elseif ($accion === 'cambiar_estado') {
        $nuevoEstado = trim((string)(filter_input(INPUT_POST, 'estado') ?? ''));
        $res = editarEstadoLibro($pdo, $usuarioId, (int)$libroId, $nuevoEstado);
        if ($res['exito']) {
            header('Location: my-lists.php?mensaje=estado_actualizado');
            exit;
        }
        $mensajeError = $res['mensaje'];
    } elseif ($accion === 'eliminar_lista') {
        $res = eliminarLibroLista($pdo, $usuarioId, (int)$libroId);
        if ($res['exito']) {
            header('Location: my-lists.php?mensaje=libro_eliminado');
            exit;
        }
        $mensajeError = $res['mensaje'];
    }
}

if (isset($_GET['mensaje'])) {
    if ($_GET['mensaje'] === 'estado_actualizado') {
        $mensajeExito = "Estado de lectura actualizado correctamente.";
    } elseif ($_GET['mensaje'] === 'libro_eliminado') {
        $mensajeExito = "Libro eliminado de tu lista.";
    }
}

// Obtener libros pertenecientes a la lista del usuario por filtros
$listaUsuario = obtenerListaUsuario(
    $pdo,
    $usuarioId,
    $busqueda !== '' ? $busqueda : null,
    $generoIdFiltro,
    $autorFiltro !== '' ? $autorFiltro : null
);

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

$gruposConfig = [
    'quiero_leer' => [
        'id'          => 'lista-por-leer',
        'etiqueta'    => 'Tu próxima aventura',
        'clase_etiq'  => '',
        'titulo'      => 'Por leer',
        'descripcion' => 'Historias esperando su turno.'
    ],
    'leyendo' => [
        'id'          => 'lista-leyendo',
        'etiqueta'    => 'Entre páginas',
        'clase_etiq'  => 'etiqueta-leyendo',
        'titulo'      => 'Leyendo ahora',
        'descripcion' => 'Una historia para acompañar tus días.'
    ],
    'leido' => [
        'id'          => 'lista-leido',
        'etiqueta'    => 'Historias completadas',
        'clase_etiq'  => 'etiqueta-favoritos',
        'titulo'      => 'Leídos',
        'descripcion' => 'Libros que ya forman parte de tu recorrido.'
    ]
];

$totalGuardados = count($listaUsuario);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Organiza tus próximas lecturas y vuelve a los libros que más te gustan en BookVerse.">
    <title>Mis listas | BookVerse</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/base.css">
    <script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script defer src="../form-validations.js"></script>
</head>
<body class="pagina-catalogo pagina-listas">
    <?php include '../includes/navbar.php'; ?>

    <section class="marco-catalogo marco-listas">
        <main class="panel-catalogo panel-listas">
            <header class="navegacion-catalogo">
                <form class="busqueda-catalogo" role="search" action="my-lists.php" method="get">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="10.5" cy="10.5" r="6.5"></circle>
                        <path d="M15.5 15.5L20 20"></path>
                    </svg>

                    <input
                        type="search"
                        name="q"
                        aria-label="Buscar por título"
                        placeholder="Buscar por título"
                        value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                    >

                    <select name="genero" aria-label="Filtrar por género">
                        <option value="">Todos los géneros</option>
                        <?php foreach ($generos as $genero): ?>
                            <option
                                value="<?= (int)$genero['id'] ?>"
                                <?= $generoIdFiltro === (int)$genero['id'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($genero['nombre'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <input
                        type="search"
                        name="autor"
                        aria-label="Buscar por autor"
                        placeholder="Buscar por autor"
                        value="<?= htmlspecialchars($autorFiltro, ENT_QUOTES, 'UTF-8') ?>"
                    >

                    <button type="submit">Buscar</button>
                </form>
            </header>

            <div class="cuerpo-listas">
                <aside class="barra-lateral-biblioteca">
                    <p class="rotulo-biblioteca">BookVerse</p>
                    <h2>Tu biblioteca</h2>
                    <p class="descripcion-biblioteca">Un lugar para cada historia.</p>
                    <nav aria-label="Navegar por mis listas">
                        <a class="seleccionado" href="#todas-las-listas">
                            <span class="simbolo-menu" aria-hidden="true"></span>
                            <span>Todas mis listas</span>
                            <b><?= $totalGuardados ?></b>
                        </a>
                        <?php foreach ($gruposConfig as $clave => $cfg): ?>
                            <a href="#<?= htmlspecialchars($cfg['id'], ENT_QUOTES, 'UTF-8') ?>">
                                <span class="simbolo-menu-cuadrado" aria-hidden="true"></span>
                                <span><?= htmlspecialchars($cfg['titulo'], ENT_QUOTES, 'UTF-8') ?></span>
                                <b><?= count($listasAgrupadas[$clave]) ?></b>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                    <div class="invitacion-listas">
                        <span aria-hidden="true"></span>
                        <p>¿Buscas una nueva lectura?</p>
                        <a href="catalog.php">Explorar el catálogo <span aria-hidden="true"></span></a>
                    </div>
                </aside>

                <section class="contenido-listas" id="todas-las-listas" aria-labelledby="titulo-listas">
                    <div class="encabezado-listas">
                        <div>
                            <p class="rotulo-listas">Tu espacio lector</p>
                            <h1 id="titulo-listas">Mis listas</h1>
                            <small>Organiza tus lecturas por estado: por leer, leyendo ahora o leídos.</small>
                        </div>
                        <a class="boton-descubrir-listas" href="catalog.php"><span aria-hidden="true"></span> Encontrar libros</a>
                    </div>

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

                    <div class="resumen-listas" aria-label="Resumen de tus listas">
                        <div><strong><?= count($listasAgrupadas['quiero_leer']) ?></strong><span>por leer</span></div>
                        <div><strong><?= count($listasAgrupadas['leyendo']) ?></strong><span>leyendo ahora</span></div>
                        <div><strong><?= count($listasAgrupadas['leido']) ?></strong><span>leídos</span></div>
                        <p><?= $totalGuardados ?> libros en total</p>
                    </div>

                    <div class="cuadricula-listas">
                        <?php foreach ($gruposConfig as $claveEstado => $cfg): ?>
                            <?php $librosGrupo = $listasAgrupadas[$claveEstado]; ?>
                            <article class="tarjeta-lista" id="<?= htmlspecialchars($cfg['id'], ENT_QUOTES, 'UTF-8') ?>">
                                <header class="encabezado-tarjeta-lista">
                                    <div>
                                        <span class="etiqueta-lista <?= htmlspecialchars($cfg['clase_etiq'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($cfg['etiqueta'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <h2><?= htmlspecialchars($cfg['titulo'], ENT_QUOTES, 'UTF-8') ?></h2>
                                        <p><?= htmlspecialchars($cfg['descripcion'], ENT_QUOTES, 'UTF-8') ?></p>
                                    </div>
                                    <span class="cantidad-lista"><?= count($librosGrupo) ?> <?= count($librosGrupo) === 1 ? 'libro' : 'libros' ?></span>
                                </header>

                                <div class="libros-lista">
                                    <?php if (empty($librosGrupo)): ?>
                                        <p class="text-muted small mb-0">No tienes libros en esta lista todavía.</p>
                                    <?php else: ?>
                                        <?php foreach ($librosGrupo as $item): ?>
                                            <div class="border rounded p-2 mb-2 bg-white">
                                                <a class="libro-lista mb-2" href="book.php?id=<?= (int)$item['libro_id'] ?>">
                                                    <img class="portada-miniatura" src="../assets/img/bv_1_libro_cerrado.svg" alt="">
                                                    <span class="datos-miniatura">
                                                        <strong><?= htmlspecialchars($item['titulo'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                        <small><?= htmlspecialchars($item['autor'], ENT_QUOTES, 'UTF-8') ?></small>
                                                    </span>
                                                    <span class="flecha-libro-lista" aria-hidden="true">↗</span>
                                                </a>
                                                <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between pt-1">
                                                    <form method="post" action="my-lists.php" class="d-flex gap-1 align-items-center">
                                                        <input type="hidden" name="accion" value="cambiar_estado">
                                                        <input type="hidden" name="libro_id" value="<?= (int)$item['libro_id'] ?>">
                                                        <select name="estado" class="form-select form-select-sm" aria-label="Cambiar estado de <?= htmlspecialchars($item['titulo'], ENT_QUOTES, 'UTF-8') ?>">
                                                            <option value="quiero_leer" <?= $item['estado'] === 'quiero_leer' ? 'selected' : '' ?>>Por leer</option>
                                                            <option value="leyendo" <?= $item['estado'] === 'leyendo' ? 'selected' : '' ?>>Leyendo ahora</option>
                                                            <option value="leido" <?= $item['estado'] === 'leido' ? 'selected' : '' ?>>Leído</option>
                                                        </select>
                                                        <button type="submit" class="btn btn-sm btn-outline-primary">Guardar</button>
                                                    </form>
                                                    <form method="post" action="my-lists.php" data-confirm="¿Quitar este libro de tu lista?">
                                                        <input type="hidden" name="accion" value="eliminar_lista">
                                                        <input type="hidden" name="libro_id" value="<?= (int)$item['libro_id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">Quitar</button>
                                                    </form>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>

                        <aside class="aviso-listas">
                            <span class="icono-aviso-listas" aria-hidden="true"></span>
                            <div>
                                <h2>Tu biblioteca puede seguir creciendo</h2>
                                <p>Explora el catálogo y encuentra nuevas historias para añadir a tus listas.</p>
                            </div>
                            <a href="catalog.php">Ver catálogo <span aria-hidden="true"></span></a>
                        </aside>
                    </div>
                </section>
            </div>
        </main>
    </section>
</body>
</html>
