<?php
// Arranca la sesión si la página aún no lo ha hecho
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// ¿Hay alguien con la sesión iniciada?
$haySesion = isset($_SESSION['usuario']);
// ¿Es el administrador?
$esAdmin = $haySesion && !empty($_SESSION['usuario']['es_admin']);
// Ruta del proyecto, escapada para usarla en los enlaces
$baseUrl = htmlspecialchars(obtenerBaseUrl(), ENT_QUOTES, 'UTF-8');
// Archivo de la página actual, para marcar su enlace en el menú
$paginaActual = basename($_SERVER['SCRIPT_NAME']);

// El moderador solo usa el panel; el lector y el visitante ven el resto de secciones.
$enlaces = $esAdmin
    ? ['home.php' => 'Inicio', 'administration.php' => 'Moderación']
    : ['home.php' => 'Inicio', 'catalog.php' => 'Catálogo', 'book-form.php' => 'Proponer un libro', 'my-lists.php' => 'Mis listas'];
?>
<?php // Cabecera común a todas las páginas ?>
<header class="site-header">
    <nav class="navbar navbar-expand-lg navbar-dark navbar-bookverse" aria-label="Navegación principal">
        <?php // Logo: lleva al panel si es el administrador y a la portada si no ?>
        <a class="navbar-brand navbar-brand-link" href="<?= $baseUrl ?><?= $esAdmin ? '/views/administration.php' : '/views/home.php' ?>">
            <img src="../assets/img/logo.svg" alt="" width="64" height="64">
            <span class="brand-text">Book<span class="brand-accent">Verse</span></span>
        </a>
        <?php // Botón hamburguesa que abre el menú en móvil ?>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#main-menu" aria-controls="main-menu" aria-expanded="false" aria-label="Abrir menú de navegación">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="main-menu">
            <ul class="navbar-nav top-links main-links">
                <?php // Un enlace por sección; la página actual lleva aria-current ?>
                <?php foreach ($enlaces as $archivo => $texto): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $baseUrl ?>/views/<?= $archivo ?>"<?= $paginaActual === $archivo ? ' aria-current="page"' : '' ?>><?= $texto ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="session-area">
                <?php // Botón de modo claro y oscuro (lo conecta theme.js) ?>
                <button class="theme-toggle" type="button" aria-label="Cambiar a modo oscuro" aria-pressed="false">
                    <i class="bi bi-moon-stars icon-moon" aria-hidden="true"></i>
                    <i class="bi bi-sun icon-sun" aria-hidden="true"></i>
                </button>
                <?php // Con sesión: saludo con el nombre y enlace para salir ?>
                <?php if ($haySesion): ?>
                    <span class="navbar-text greeting">Hola, <strong><?= htmlspecialchars($_SESSION['usuario']['nombre'], ENT_QUOTES, 'UTF-8') ?></strong></span>
                    <a class="session-link" href="<?= $baseUrl ?>/auth/logout.php">Cerrar sesión</a>
                <?php // Sin sesión: enlace para entrar ?>
                <?php else: ?>
                    <a class="session-link" href="<?= $baseUrl ?>/auth/login.php">Iniciar sesión</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>
