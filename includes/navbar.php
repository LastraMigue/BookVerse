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
                    <svg class="icon-moon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg>
                    <svg class="icon-sun" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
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
