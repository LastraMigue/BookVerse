<?php
// Bloque oscuro con el título de la página y el gif. Cada vista lo pinta llamando a renderizarBanner().

/**
 * Pinta el banner de una página.
 *
 * @param array $banner Datos del banner:
 *                      id, rotulo, titulo, texto (opcional),
 *                      datos (opcional: [[número, texto], ...]) y accion (opcional: [href, texto]).
 * @return void
 */
function renderizarBanner(array $banner): void
{
?>
<section class="banner page-banner" aria-labelledby="<?= htmlspecialchars((string)$banner['id'], ENT_QUOTES, 'UTF-8') ?>">
    <div>
        <?php // Rótulo pequeño encima del título ?>
        <p class="eyebrow"><?= htmlspecialchars((string)$banner['rotulo'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php // Título de la página; su id lo usa aria-labelledby de la sección ?>
        <h1 class="page-title" id="<?= htmlspecialchars((string)$banner['id'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)$banner['titulo'], ENT_QUOTES, 'UTF-8') ?></h1>
        <?php // Texto de introducción, solo si la página lo pasa ?>
        <?php if (!empty($banner['texto'])): ?>
            <p class="lead-text"><?= htmlspecialchars((string)$banner['texto'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php // Cifras del banner (por ejemplo «5 libros»), si las hay ?>
        <?php if (!empty($banner['datos'])): ?>
            <div class="banner-stats">
                <?php foreach ($banner['datos'] as $dato): ?>
                    <span><strong><?= (int)$dato[0] ?></strong> <?= htmlspecialchars((string)$dato[1], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php // Botón de acción opcional ?>
        <?php if (!empty($banner['accion'])): ?>
            <a class="btn btn-gold mt-4" href="<?= htmlspecialchars((string)$banner['accion'][0], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)$banner['accion'][1], ENT_QUOTES, 'UTF-8') ?></a>
        <?php endif; ?>
    </div>
    <?php // GIF animado decorativo (alt vacío: no aporta información) ?>
    <img class="banner-gif" src="../assets/media/bookverse.gif" alt="" width="640" height="480">
</section>
<?php
}
