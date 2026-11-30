<?php
// BookVerse — Mis listas de lectura (requiere sesión)

require_once __DIR__ . '/../includes/auth.php';

exigirSesion(obtenerBaseUrl() . '/views/my-lists.php');

// Cargar la lógica de las listas y los géneros
require_once __DIR__ . '/../includes/lista.php';
require_once __DIR__ . '/../includes/libros.php';

// Obtener el ID del usuario autenticado
$usuarioId = obtenerUsuarioIdSesion();

// Recoger los filtros enviados mediante GET
$busqueda = trim($_GET['q'] ?? '');
$autorFiltro = trim($_GET['autor'] ?? '');

$generoIdFiltro = filter_input(INPUT_GET, 'genero', FILTER_VALIDATE_INT);

if ($generoIdFiltro === false || $generoIdFiltro <= 0) {
    $generoIdFiltro = null;
}

// Obtener los géneros disponibles
$generos = obtenerGeneros($pdo);

// Obtener los libros de las listas del usuario aplicando los filtros
$librosUsuario = obtenerListaUsuario(
    $pdo,
    $usuarioId,
    $busqueda !== '' ? $busqueda : null,
    $generoIdFiltro,
    $autorFiltro !== '' ? $autorFiltro : null
);

// Agrupar los libros según su estado de lectura
$librosPorEstado = [
    'quiero_leer' => [],
    'leyendo' => [],
    'leido' => []
];

foreach ($librosUsuario as $libro) {
    $librosPorEstado[$libro['estado']][] = $libro;
}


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
                        <a class="seleccionado" href="#todas-las-listas"><span class="simbolo-menu" aria-hidden="true"></span><span>Todas mis listas</span><b>3</b></a>
                        <a href="#lista-por-leer"><span class="simbolo-menu-cuadrado" aria-hidden="true"></span><span>Por leer</span><b>3</b></a>
                        <a href="#lista-leyendo"><span class="simbolo-menu-cuadrado" aria-hidden="true"></span><span>Leyendo ahora</span><b>2</b></a>
                        <a href="#lista-favoritos"><span class="simbolo-menu-cuadrado" aria-hidden="true"></span><span>Leídos</span><b>3</b></a>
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
                            <small>Organiza tus lecturas y guarda los libros que quieres descubrir.</small>
                        </div>
                        <a class="boton-descubrir-listas" href="catalog.php"><span aria-hidden="true"></span> Encontrar libros</a>
                    </div>

                    <div class="resumen-listas" aria-label="Resumen de ejemplo">
                        <div><strong>3</strong><span>listas creadas</span></div>
                        <div><strong>8</strong><span>libros guardados</span></div>
                        <div><strong>2</strong><span>lecturas en curso</span></div>
                        <p>Contenido de ejemplo</p>
                    </div>

                    <div class="cuadricula-listas">
                        <article class="tarjeta-lista" id="lista-por-leer">
                            <header class="encabezado-tarjeta-lista">
                                <div>
                                    <span class="etiqueta-lista">Tu próxima aventura</span>
                                    <h2>Por leer</h2>
                                    <p>Historias esperando su turno.</p>
                                </div>
                                <span class="cantidad-lista">3 libros</span>
                            </header>
                            <div class="libros-lista">
                                <?php if (empty($librosPorEstado['quiero_leer'])): ?>
                                    <p>No tienes libros pendientes de lectura.</p>
                                <?php else: ?>
                                    <?php foreach ($librosPorEstado['quiero_leer'] as $libro): ?>
                                        <a class="libro-lista" href="book.php?id=<?= (int)$libro['libro_id'] ?>">
                                            <img class="portada-miniatura" src="../assets/img/bv_1_libro_cerrado.svg" alt="Libro cerrado por defecto">
                                            <span class="datos-miniatura">
                                            <strong><?= htmlspecialchars($libro['titulo'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            <small><?= htmlspecialchars($libro['autor'], ENT_QUOTES, 'UTF-8') ?></small>
                                            </span>
                                            <span class="flecha-libro-lista" aria-hidden="true">↗</span>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </article>

                        <article class="tarjeta-lista" id="lista-leyendo">
                            <header class="encabezado-tarjeta-lista">
                                <div>
                                    <span class="etiqueta-lista etiqueta-leyendo">Entre páginas</span>
                                    <h2>Leyendo ahora</h2>
                                    <p>Una historia para acompañar tus días.</p>
                                </div>
                                <span class="cantidad-lista">2 libros</span>
                            </header>
                            <div class="libros-lista">
                                <?php if (empty($librosPorEstado['leyendo'])): ?>
                                    <p>No tienes libros que estés leyendo actualmente.</p>
                                <?php else: ?>
                                    <?php foreach ($librosPorEstado['leyendo'] as $libro): ?>
                                        <a class="libro-lista" href="book.php?id=<?= (int)$libro['libro_id'] ?>">
                                        <img class="portada-miniatura" src="../assets/img/bv_1_libro_cerrado.svg" alt="Libro cerrado por defecto">
                                        <span class="datos-miniatura">
                                        <strong><?= htmlspecialchars($libro['titulo'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <small><?= htmlspecialchars($libro['autor'], ENT_QUOTES, 'UTF-8') ?></small>
                                        </span>
                                        <span class="flecha-libro-lista" aria-hidden="true">↗</span>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </article>

                        <article class="tarjeta-lista" id="lista-favoritos">
                            <header class="encabezado-tarjeta-lista">
                                <div>
                                    <span class="etiqueta-lista etiqueta-favoritos">Para volver siempre</span>
                                    <h2>Leídos</h2>
                                    <p>Libros que merecen un lugar especial.</p>
                                </div>
                                <span class="cantidad-lista">3 libros</span>
                            </header>
                            
                        <div class="libros-lista">
                            <?php if (empty($librosPorEstado['leido'])): ?>
                                <p>No tienes libros leídos.</p>
                            <?php else: ?>
                                <?php foreach ($librosPorEstado['leido'] as $libro): ?>
                                    <a class="libro-lista" href="book.php?id=<?= (int)$libro['libro_id'] ?>">
                                        <img class="portada-miniatura" src="../assets/img/bv_1_libro_cerrado.svg" alt="Libro cerrado por defecto">
                                        <span class="datos-miniatura">
                                            <strong><?= htmlspecialchars($libro['titulo'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            <small><?= htmlspecialchars($libro['autor'], ENT_QUOTES, 'UTF-8') ?></small>
                                        </span>
                                        <span class="flecha-libro-lista" aria-hidden="true">↗</span>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        </article>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
