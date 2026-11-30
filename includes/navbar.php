<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$haySesion = isset($_SESSION['usuario']);
$esAdmin = $haySesion && !empty($_SESSION['usuario']['es_admin']);
$baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
?>
<header class="barra-superior barra-inicio">
    <nav class="navbar navbar-expand-lg navbar-dark navbar-bookverse" aria-label="Navegación principal">
        <a class="navbar-brand navbar-marca" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?><?= $esAdmin ? '/views/administration.php' : '/views/home.php' ?>">
            <img src="../assets/img/bv_1_libro_cerra.svg" alt="Libro cerrado" width="64" height="64">
            <span class="marca-texto">Book<span class="marca-acento">Verse</span></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu-principal" aria-controls="menu-principal" aria-expanded="false" aria-label="Abrir menú de navegación">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu-principal">
            <ul class="navbar-nav enlaces-superiores">
                <li class="nav-item"><a class="nav-link" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/views/home.php">Inicio</a></li>
                <?php if ($esAdmin): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/views/administration.php">Moderación</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/views/catalog.php">Catálogo</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/views/book-form.php">Proponer un libro</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/views/my-lists.php">Mis listas</a></li>
                <?php endif; ?>
                <?php if ($haySesion): ?>
                    <li class="nav-item">
                        <span class="nav-link">Hola, <?= htmlspecialchars($_SESSION['usuario']['nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/auth/logout.php">Cerrar sesión</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/auth/login.php">Iniciar sesión</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
</header>
