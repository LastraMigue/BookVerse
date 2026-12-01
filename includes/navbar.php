<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$haySesion = isset($_SESSION['usuario']);
$esAdmin = $haySesion && !empty($_SESSION['usuario']['es_admin']);
$baseUrl = htmlspecialchars(obtenerBaseUrl(), ENT_QUOTES, 'UTF-8');
$paginaActual = basename($_SERVER['SCRIPT_NAME']);

// El moderador solo usa el panel; el lector y el visitante ven el resto de secciones.
$enlaces = $esAdmin
    ? ['home.php' => 'Inicio', 'administration.php' => 'Moderación']
    : ['home.php' => 'Inicio', 'catalog.php' => 'Catálogo', 'book-form.php' => 'Proponer un libro', 'my-lists.php' => 'Mis listas'];
?>
<header class="site-header">
    <nav class="navbar navbar-expand-lg navbar-dark navbar-bookverse" aria-label="Navegación principal">
        <a class="navbar-brand navbar-brand-link" href="<?= $baseUrl ?><?= $esAdmin ? '/views/administration.php' : '/views/home.php' ?>">
            <img src="../assets/img/logo.svg" alt="" width="64" height="64">
            <span class="brand-text">Book<span class="brand-accent">Verse</span></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#main-menu" aria-controls="main-menu" aria-expanded="false" aria-label="Abrir menú de navegación">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="main-menu">
            <ul class="navbar-nav top-links main-links">
                <?php foreach ($enlaces as $archivo => $texto): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $baseUrl ?>/views/<?= $archivo ?>"<?= $paginaActual === $archivo ? ' aria-current="page"' : '' ?>><?= $texto ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="session-area">
                <button class="theme-toggle" type="button" aria-label="Cambiar a modo oscuro" aria-pressed="false">
                    <i class="bi bi-moon-stars icon-moon" aria-hidden="true"></i>
                    <i class="bi bi-sun icon-sun" aria-hidden="true"></i>
                </button>
                <?php if ($haySesion): ?>
                    <span class="navbar-text greeting">Hola, <strong><?= htmlspecialchars($_SESSION['usuario']['nombre'], ENT_QUOTES, 'UTF-8') ?></strong></span>
                    <a class="session-link" href="<?= $baseUrl ?>/auth/logout.php">Cerrar sesión</a>
                <?php else: ?>
                    <a class="session-link" href="<?= $baseUrl ?>/auth/login.php">Iniciar sesión</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>
