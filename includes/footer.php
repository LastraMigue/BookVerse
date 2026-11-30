<?php
$baseUrlPie = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
?>
<footer class="site-footer">
    <a class="footer-brand" href="<?= htmlspecialchars($baseUrlPie, ENT_QUOTES, 'UTF-8') ?>/views/home.php">Book<span class="brand-highlight">Verse</span></a>
    <p>Libros propuestos por lectores y revisados por moderadores.</p>
</footer>
