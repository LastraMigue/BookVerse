<?php
$baseUrlPie = obtenerBaseUrl();
?>
<footer class="site-footer">
    <a class="footer-logo" href="<?= htmlspecialchars($baseUrlPie, ENT_QUOTES, 'UTF-8') ?>/views/home.php">
        <br><img src="<?= htmlspecialchars($baseUrlPie, ENT_QUOTES, 'UTF-8') ?>/assets/img/bv_1_libro_cerra.svg" alt="" width="48" height="48">
        <span class="footer-brand">Book<span class="brand-highlight">Verse</span></span>
    </a>
    
    <p class="footer-credits">
        Libros propuestos por lectores y revisados por moderadores. Portadas de dominio público
        procedentes de
        <a href="https://commons.wikimedia.org/" rel="noopener noreferrer" target="_blank">Wikimedia Commons</a>;
        fotografías, audio y vídeo con licencia libre de
        <a href="https://pixabay.com/" rel="noopener noreferrer" target="_blank">Pixabay</a>.
    </p>
</footer>
