<?php
// Bloque oscuro con el título de la página y el gif. La vista rellena $banner antes de incluirlo:
// id, rotulo, titulo, texto (opcional), datos (opcional: [[número, texto], ...]) y accion (opcional: [href, texto]).
?>
<section class="banner page-banner" aria-labelledby="<?= htmlspecialchars((string)$banner['id'], ENT_QUOTES, 'UTF-8') ?>">
    <div>
        <p class="eyebrow"><?= htmlspecialchars((string)$banner['rotulo'], ENT_QUOTES, 'UTF-8') ?></p>
        <h1 class="page-title" id="<?= htmlspecialchars((string)$banner['id'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)$banner['titulo'], ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if (!empty($banner['texto'])): ?>
            <p class="lead-text"><?= htmlspecialchars((string)$banner['texto'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if (!empty($banner['datos'])): ?>
            <div class="banner-stats">
                <?php foreach ($banner['datos'] as $dato): ?>
                    <span><strong><?= (int)$dato[0] ?></strong> <?= htmlspecialchars((string)$dato[1], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($banner['accion'])): ?>
            <a class="btn btn-gold mt-4" href="<?= htmlspecialchars((string)$banner['accion'][0], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)$banner['accion'][1], ENT_QUOTES, 'UTF-8') ?></a>
        <?php endif; ?>
    </div>
    <img class="banner-gif" src="../assets/media/bookverse.gif" alt="" width="640" height="480">
</section>
